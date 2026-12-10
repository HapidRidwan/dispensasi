<?php

namespace App\Services;

use App\Models\Dispensation;
use App\Models\DispensationLog;
use App\Models\DispensationType;
use App\Models\TeacherAssignment;
use App\Models\User;

class ApprovalService
{
    public function log(Dispensation $dispensation, User $user, string $action, ?string $oldStatus, ?string $newStatus, ?string $description = null): DispensationLog
    {
        return DispensationLog::create([
            'dispensation_id' => $dispensation->id,
            'user_id' => $user->id,
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'description' => $description,
            'created_at' => now(),
        ]);
    }

    public function teacherVerify(Dispensation $dispensation, User $guru, bool $approved, ?string $notes = null): Dispensation
    {
        if (! $approved && empty($notes)) {
            throw new \InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        $old = $dispensation->status;
        $isStudentDispensation = $dispensation->isStudentDispensation();
        $stage = $isStudentDispensation ? 'PEMBINA' : 'GURU';

        $dispensation->approvals()->create([
            'reviewer_id' => $guru->id,
            'stage' => $stage,
            'status' => $approved ? 'APPROVED' : 'REJECTED',
            'notes' => $notes,
            'reviewed_at' => now(),
        ]);

        if ($approved) {
            if ($isStudentDispensation) {
                $dispensation->update(['status' => Dispensation::STATUS_ADMIN_REVIEW]);
                $this->log($dispensation, $guru, 'PEMBINA_VERIFY', $old, $dispensation->status, $notes);
                app(NotificationService::class)->notifyTeacherVerified($dispensation->fresh());
            } else {
                $updates = ['status' => Dispensation::STATUS_TEACHER_VERIFIED];

                if (! $dispensation->picket_assignment_id && $dispensation->date_start) {
                    $picket = TeacherAssignment::activePicketForDate($dispensation->date_start);
                    if ($picket) {
                        $updates['picket_assignment_id'] = $picket->id;
                    }
                }

                $dispensation->update($updates);
                $this->log($dispensation, $guru, 'GURU_VERIFY', $old, $dispensation->status, $notes);
                app(NotificationService::class)->notifyTeacherVerified($dispensation->fresh());
            }
        } else {
            $dispensation->update(['status' => Dispensation::STATUS_REJECTED, 'rejection_reason' => $notes]);
            $this->log($dispensation, $guru, $isStudentDispensation ? 'PEMBINA_REJECT' : 'GURU_REJECT', $old, $dispensation->status, $notes);
            $notifications = app(NotificationService::class);
            $targets = collect([$dispensation->applicant_user_id])
                ->merge($notifications->recipientUserIds($dispensation));

            if ($isStudentDispensation) {
                foreach ($dispensation->recipients()->with('student')->get() as $recipient) {
                    if ($recipient->student) {
                        $targets = $targets->merge($notifications->homeroomTeacherUserIds($recipient->student));
                    }
                }
            }

            $notifications->notifyUsers(
                $targets->filter(),
                $isStudentDispensation ? 'Dispensasi Ditolak Pembina / Pembimbing' : 'Surat Izin Ditolak Wali Kelas',
                'Pengajuan "'.$dispensation->title.'" ditolak: '.$notes,
                'DISPENSATION',
                $dispensation->id,
            );
            $notifications->broadcastDispensationChange($dispensation->fresh(), 'teacher_rejected');
        }

        return $dispensation->fresh();
    }

    public function picketConfirm(Dispensation $dispensation, User $picketUser, bool $approved, ?string $notes = null, ?string $securityName = null): Dispensation
    {
        if (! $dispensation->isStudentPermit()) {
            throw new \InvalidArgumentException('Guru Piket hanya dapat mengonfirmasi surat izin pribadi siswa.');
        }

        if (! $approved && empty($notes)) {
            throw new \InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        $old = $dispensation->status;

        $dispensation->approvals()->create([
            'reviewer_id' => $picketUser->id,
            'stage' => 'GURU_PIKET',
            'status' => $approved ? 'APPROVED' : 'REJECTED',
            'notes' => $notes,
            'reviewed_at' => now(),
        ]);

        if ($approved) {
            $updates = [
                'status' => Dispensation::STATUS_APPROVED,
                'rejection_reason' => null,
            ];

            if (filled($securityName)) {
                $updates['security_name'] = $securityName;
            }

            if (! $dispensation->picket_assignment_id && $dispensation->date_start) {
                $picket = TeacherAssignment::activePicketForDate($dispensation->date_start);
                if ($picket) {
                    $updates['picket_assignment_id'] = $picket->id;
                }
            }

            $dispensation->update($updates);
            $this->log($dispensation, $picketUser, 'PIKET_APPROVE', $old, $dispensation->status, $notes);
        } else {
            $dispensation->update([
                'status' => Dispensation::STATUS_REJECTED,
                'rejection_reason' => $notes,
            ]);
            $this->log($dispensation, $picketUser, 'PIKET_REJECT', $old, $dispensation->status, $notes);
        }

        $freshDispensation = $dispensation->fresh(['type', 'picketAssignment.teacher.user']);
        app(NotificationService::class)->notifyPicketDecision($freshDispensation, $approved);

        return $freshDispensation;
    }

    public function adminReview(Dispensation $dispensation, User $admin, bool $approved, ?string $notes = null): Dispensation
    {
        if (! $approved && empty($notes)) {
            throw new \InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        $old = $dispensation->status;

        $dispensation->approvals()->create([
            'reviewer_id' => $admin->id,
            'stage' => 'ADMIN',
            'status' => $approved ? 'APPROVED' : 'REJECTED',
            'notes' => $notes,
            'reviewed_at' => now(),
        ]);

        if ($approved) {
            $dispensation->update(['status' => Dispensation::STATUS_APPROVED, 'rejection_reason' => null]);
            $this->log($dispensation, $admin, 'ADMIN_APPROVE', $old, $dispensation->status, $notes);
        } else {
            $dispensation->update(['status' => Dispensation::STATUS_REJECTED, 'rejection_reason' => $notes]);
            $this->log($dispensation, $admin, 'ADMIN_REJECT', $old, $dispensation->status, $notes);
        }

        $freshDispensation = $dispensation->fresh(['type']);
        $notifications = app(NotificationService::class);

        if ($approved && ($freshDispensation->letter_kind === Dispensation::KIND_TEACHER_DUTY || $freshDispensation->type?->category === DispensationType::CATEGORY_ACTIVITY)) {
            $notifications->notifyActivityApproved($freshDispensation);
        } else {
            $notifications->notifyAdminDecision($freshDispensation, $approved);
        }

        return $freshDispensation;
    }

    public function markDocumentGenerated(Dispensation $dispensation, User $admin, string $documentNumber): Dispensation
    {
        $old = $dispensation->status;
        $dispensation->update(['status' => Dispensation::STATUS_PDF_GENERATED, 'document_number' => $documentNumber]);
        $this->log($dispensation, $admin, 'PDF_GENERATED', $old, $dispensation->status, 'Nomor dokumen: '.$documentNumber);
        app(NotificationService::class)->broadcastDispensationChange($dispensation->fresh(), 'document_generated');

        return $dispensation->fresh();
    }
}
