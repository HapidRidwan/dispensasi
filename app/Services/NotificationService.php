<?php

namespace App\Services;

use App\Events\DispensationUpdated;
use App\Events\NotificationCreated;
use App\Events\TeacherAssignmentUpdated;
use App\Models\Dispensation;
use App\Models\Notification;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    public function notifyUsers(iterable $userIds, string $title, string $message, string $type = 'INFO', ?int $dispensationId = null): void
    {
        foreach (collect($userIds)->unique() as $userId) {
            $user = User::find($userId);

            if (! $user || ! $user->is_active) {
                continue;
            }

            $notification = Notification::create([
                'user_id' => $user->id,
                'dispensation_id' => $dispensationId,
                'title' => $title,
                'message' => $message,
                'notification_type' => $type,
            ]);

            event(new NotificationCreated($notification));

            app(PushNotificationService::class)->sendToUser($user, $title, $message);
        }
    }

    public function broadcastDispensationChange(Dispensation $dispensation, string $action = 'updated'): void
    {
        event(new DispensationUpdated($dispensation, $action));
    }

    public function homeroomTeacherUserIds(Student $student): Collection
    {
        $classIds = $student->enrollments()->where('is_active', true)->pluck('class_id');

        return TeacherAssignment::where('assignment_type', TeacherAssignment::TYPE_HOMEROOM)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', today()))
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->whereIn('class_id', $classIds)
            ->with('teacher.user')
            ->get()
            ->pluck('teacher.user_id')
            ->filter()
            ->values();
    }

    public function responsibleUserIds(Dispensation $dispensation): Collection
    {
        return $dispensation->responsibles()->with('teacher.user')->get()
            ->pluck('teacher.user_id')->filter()->values();
    }

    public function adminUserIds(): Collection
    {
        return User::where('role', User::ROLE_ADMIN)->where('is_active', true)->pluck('id');
    }

    public function picketUserIds(): Collection
    {
        return User::where('role', User::ROLE_GURU_PIKET)->where('is_active', true)->pluck('id');
    }

    public function recipientUserIds(Dispensation $dispensation): Collection
    {
        return $dispensation->recipients()->with('student.user')->get()
            ->pluck('student.user_id')->filter()->values();
    }

    /**
     * Notifikasi setelah siswa mengajukan surat izin pribadi (ke wali kelas).
     */
    public function notifyStudentSubmitted(Dispensation $dispensation): void
    {
        $recipient = $dispensation->recipients()->with('student')->first();

        if ($recipient && $recipient->student) {
            $this->notifyUsers(
                $this->homeroomTeacherUserIds($recipient->student),
                'Pengajuan Surat Izin Siswa',
                'Siswa mengajukan surat izin: '.$dispensation->title,
                'DISPENSATION',
                $dispensation->id,
            );
        }

        $this->broadcastDispensationChange($dispensation, 'submitted');
    }

    /**
     * Notifikasi setelah siswa atau wali kelas mengajukan dispensasi kegiatan/perlombaan ke Pembina / Pembimbing.
     */
    public function notifyStudentDispensationSubmitted(Dispensation $dispensation): void
    {
        $responsibleUserIds = $this->responsibleUserIds($dispensation)
            ->reject(fn ($id) => (int) $id === (int) $dispensation->applicant_user_id);

        $this->notifyUsers(
            $responsibleUserIds,
            'Verifikasi Dispensasi Kegiatan',
            'Pengajuan dispensasi "'.$dispensation->title.'" menunggu verifikasi Anda sebagai Pembina / Pembimbing.',
            'DISPENSATION',
            $dispensation->id,
        );

        $homeroomUserIds = $this->dispensationHomeroomUserIds($dispensation)
            ->reject(fn ($id) => (int) $id === (int) $dispensation->applicant_user_id || $responsibleUserIds->contains($id));

        $this->notifyUsers(
            $homeroomUserIds,
            'Dispensasi Siswa untuk Diketahui',
            'Siswa perwalian Anda mengajukan dispensasi "'.$dispensation->title.'" (menunggu verifikasi Pembina / Pembimbing).',
            'DISPENSATION',
            $dispensation->id,
        );

        $this->broadcastDispensationChange($dispensation, 'submitted');
    }

    /**
     * Notifikasi setelah Pembina / Guru Pembimbing membuat langsung dispensasi kegiatan untuk diteruskan ke Tata Usaha.
     */
    public function notifyStudentDispensationReadyForAdmin(Dispensation $dispensation): void
    {
        $this->notifyUsers(
            $this->adminUserIds(),
            'Dispensasi Siswa Baru',
            'Pengajuan dispensasi "'.$dispensation->title.'" telah diketahui Pembina/Pembimbing dan menunggu persetujuan Tata Usaha.',
            'DISPENSATION',
            $dispensation->id,
        );

        $homeroomUserIds = $this->dispensationHomeroomUserIds($dispensation)
            ->reject(fn ($id) => (int) $id === (int) $dispensation->applicant_user_id);

        $this->notifyUsers(
            $homeroomUserIds,
            'Dispensasi Siswa untuk Diketahui',
            'Siswa perwalian Anda diajukan dispensasi "'.$dispensation->title.'" oleh Pembina / Pembimbing ke Tata Usaha.',
            'DISPENSATION',
            $dispensation->id,
        );

        $this->broadcastDispensationChange($dispensation, 'teacher_verified');
    }

    public function dispensationHomeroomUserIds(Dispensation $dispensation): Collection
    {
        $homeroomUserIds = collect();

        foreach ($dispensation->recipients()->with('student')->get() as $recipient) {
            if ($recipient->student) {
                $homeroomUserIds = $homeroomUserIds->merge($this->homeroomTeacherUserIds($recipient->student));
            }
        }

        return $homeroomUserIds->filter()->unique()->values();
    }

    /**
     * Notifikasi setelah guru memverifikasi surat izin pribadi siswa (ke Guru Piket)
     * atau setelah Pembina memverifikasi dispensasi kegiatan (ke Tata Usaha).
     */
    public function notifyTeacherVerified(Dispensation $dispensation): void
    {
        if ($dispensation->isStudentPermit()) {
            $this->notifyUsers(
                $this->picketUserIds(),
                'Surat Izin Siswa Siap Konfirmasi',
                'Surat izin "'.$dispensation->title.'" telah dikonfirmasi wali kelas dan menunggu konfirmasi Guru Piket.',
                'PERMIT',
                $dispensation->id,
            );
        } else {
            $this->notifyUsers(
                $this->adminUserIds(),
                'Dispensasi Siap Diverifikasi',
                'Dispensasi "'.$dispensation->title.'" telah diverifikasi Pembina/Pembimbing dan menunggu persetujuan Tata Usaha.',
                'DISPENSATION',
                $dispensation->id,
            );
        }

        $this->broadcastDispensationChange($dispensation, 'teacher_verified');
    }

    /**
     * Notifikasi setelah Guru Piket menyetujui/menolak surat izin pribadi siswa.
     */
    public function notifyPicketDecision(Dispensation $dispensation, bool $approved): void
    {
        $title = $approved ? 'Surat Izin Disetujui Guru Piket' : 'Surat Izin Ditolak Guru Piket';

        $targets = collect([$dispensation->applicant_user_id])
            ->merge($this->recipientUserIds($dispensation));

        foreach ($dispensation->recipients()->with('student')->get() as $recipient) {
            if ($recipient->student) {
                $targets = $targets->merge($this->homeroomTeacherUserIds($recipient->student));
            }
        }

        $this->notifyUsers(
            $targets->filter(),
            $title,
            'Surat izin "'.$dispensation->title.'" '.($approved ? 'disetujui dan siap dicetak oleh Guru Piket / diunduh.' : 'ditolak oleh Guru Piket: '.$dispensation->rejection_reason),
            'PERMIT',
            $dispensation->id,
        );

        $this->broadcastDispensationChange($dispensation, $approved ? 'picket_approved' : 'picket_rejected');
    }

    /**
     * Notifikasi setelah guru mengajukan dispensasi pribadi atau surat tugas ke Tata Usaha.
     */
    public function notifyTeacherDispensationSubmitted(Dispensation $dispensation): void
    {
        $label = $dispensation->letter_kind === Dispensation::KIND_TEACHER_DUTY ? 'Surat Tugas' : 'Dispensasi Guru';

        $this->notifyUsers(
            $this->adminUserIds(),
            $label.' Baru',
            $label.' "'.$dispensation->title.'" menunggu persetujuan Tata Usaha.',
            $dispensation->letter_kind === Dispensation::KIND_TEACHER_DUTY ? 'ACTIVITY' : 'DISPENSATION',
            $dispensation->id,
        );

        if ($dispensation->letter_kind === Dispensation::KIND_TEACHER_DUTY) {
            $coResponsibles = $this->responsibleUserIds($dispensation)
                ->reject(fn ($id) => (int) $id === (int) $dispensation->applicant_user_id);
            $homerooms = $this->dispensationHomeroomUserIds($dispensation)
                ->reject(fn ($id) => (int) $id === (int) $dispensation->applicant_user_id || $coResponsibles->contains($id));

            $this->notifyUsers(
                $coResponsibles,
                'Penugasan Pendamping Kegiatan',
                'Anda tercantum pada '.$label.' "'.$dispensation->title.'" (menunggu persetujuan Tata Usaha).',
                'ACTIVITY',
                $dispensation->id,
            );
            $this->notifyUsers(
                $homerooms,
                'Dispensasi Siswa untuk Diketahui',
                'Siswa perwalian Anda tercantum pada kegiatan "'.$dispensation->title.'" (menunggu persetujuan Tata Usaha).',
                'ACTIVITY',
                $dispensation->id,
            );
        }

        $this->broadcastDispensationChange($dispensation, 'submitted');
    }

    /**
     * Notifikasi setelah Tata Usaha menyetujui/menolak.
     */
    public function notifyAdminDecision(Dispensation $dispensation, bool $approved): void
    {
        $title = $approved ? 'Pengajuan Disetujui Tata Usaha' : 'Pengajuan Ditolak Tata Usaha';

        $targets = collect([$dispensation->applicant_user_id])
            ->merge($this->recipientUserIds($dispensation))
            ->merge($this->responsibleUserIds($dispensation));

        foreach ($dispensation->recipients()->with('student')->get() as $recipient) {
            if ($recipient->student) {
                $targets = $targets->merge($this->homeroomTeacherUserIds($recipient->student));
            }
        }

        $this->notifyUsers(
            $targets->filter(),
            $title,
            $dispensation->letterKindLabel().' "'.$dispensation->title.'" '.($approved ? 'disetujui oleh Tata Usaha.' : 'ditolak oleh Tata Usaha.'),
            'DISPENSATION',
            $dispensation->id,
        );

        $this->broadcastDispensationChange($dispensation, $approved ? 'admin_approved' : 'admin_rejected');
    }

    /**
     * Notifikasi untuk kegiatan / surat tugas ke semua pihak terkait.
     */
    public function notifyActivityApproved(Dispensation $dispensation): void
    {
        $targets = collect([$dispensation->applicant_user_id])
            ->merge($this->responsibleUserIds($dispensation))
            ->merge($this->recipientUserIds($dispensation));

        foreach ($dispensation->recipients()->with('student')->get() as $recipient) {
            if ($recipient->student) {
                $targets = $targets->merge($this->homeroomTeacherUserIds($recipient->student));
            }
        }

        $this->notifyUsers(
            $targets->filter(),
            'Surat Tugas & Dispensasi Disetujui',
            '"'.$dispensation->title.'" telah disetujui oleh Tata Usaha dan masuk ke daftar surat siswa/guru terkait.',
            'ACTIVITY',
            $dispensation->id,
        );

        $this->broadcastDispensationChange($dispensation, 'activity_approved');
    }

    /**
     * Kirim notifikasi jadwal piket ke guru yang bersangkutan via WebSocket.
     */
    public function notifyPicketScheduleAssigned(TeacherAssignment $assignment): bool
    {
        $assignment->loadMissing('teacher.user');
        $user = $assignment->teacher?->user;

        if (! $user || ! $user->is_active || $assignment->assignment_type !== TeacherAssignment::TYPE_DUTY) {
            return false;
        }

        $timeRange = substr((string) $assignment->start_time, 0, 5).'–'.substr((string) $assignment->end_time, 0, 5);
        $this->notifyTeacherAssignmentChanged(
            $assignment,
            'assigned',
            'Anda dijadwalkan menjadi Guru Piket setiap hari '.$assignment->day_of_week.' pukul '.$timeRange.'.',
        );

        return true;
    }

    public function notifyTeacherAssignmentChanged(TeacherAssignment $assignment, string $action, ?string $message = null): void
    {
        $assignment->loadMissing('teacher.user', 'class');
        $user = $assignment->teacher?->user;

        event(new TeacherAssignmentUpdated($assignment, $action));

        if (! $user || ! $user->is_active) {
            return;
        }

        $description = $message ?? match ($action) {
            'assigned' => match ($assignment->assignment_type) {
                TeacherAssignment::TYPE_HOMEROOM => 'Anda ditugaskan sebagai wali kelas '.$assignment->class?->name.'.',
                TeacherAssignment::TYPE_EXTRACURRICULAR => 'Anda ditugaskan sebagai pembina '.$assignment->activity_name.'.',
                default => 'Penugasan guru Anda telah diperbarui.',
            },
            'removed' => 'Penugasan '.($assignment->activity_name ?: $assignment->class?->name ?: 'guru').' telah dinonaktifkan.',
            default => 'Penugasan guru Anda telah diperbarui.',
        };

        $this->notifyUsers(
            [$user->id],
            'Penugasan Guru Diperbarui',
            $description,
            $assignment->assignment_type === TeacherAssignment::TYPE_DUTY ? 'PICKET_SCHEDULE' : 'TEACHER_ASSIGNMENT',
        );
    }
}
