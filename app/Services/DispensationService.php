<?php

namespace App\Services;

use App\Models\Dispensation;
use App\Models\DispensationAttachment;
use App\Models\DispensationType;
use App\Models\SchoolSignatory;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DispensationService
{
    public function __construct(
        protected ApprovalService $approvals,
        protected NotificationService $notifications,
    ) {}

    /**
     * Surat izin pribadi siswa:
     * - Siswa -> Wali Kelas (SUBMITTED) -> Guru Piket (TEACHER_VERIFIED) -> Cetak (APPROVED).
     * - Guru membuatkan untuk siswa -> langsung terkonfirmasi Wali Kelas (TEACHER_VERIFIED) -> Guru Piket.
     */
    public function createStudentPermit(User $applicant, array $data, ?UploadedFile $file = null): Dispensation
    {
        return DB::transaction(function () use ($applicant, $data, $file) {
            $dateStart = Carbon::parse($data['date_start']);
            $picketAssignmentId = $data['picket_assignment_id']
                ?? TeacherAssignment::activePicketForDate($dateStart)?->id;

            $dispensation = Dispensation::create([
                'applicant_user_id' => $applicant->id,
                'type_id' => $data['type_id'],
                'letter_kind' => Dispensation::KIND_STUDENT_PERMIT,
                'picket_assignment_id' => $picketAssignmentId,
                'permit_direction' => $data['permit_direction'] ?? 'KELUAR',
                'other_type' => $data['other_type'] ?? null,
                'title' => $data['title'],
                'reason' => $data['reason'] ?? null,
                'date_start' => $data['date_start'],
                'date_end' => $data['date_end'] ?? null,
                'time_start' => $data['time_start'] ?? null,
                'time_end' => $data['time_end'] ?? null,
                'location' => $data['location'] ?? null,
                'destination' => $data['destination'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => Dispensation::STATUS_SUBMITTED,
                'signature_details' => $this->signatureDetails($data['signatory_ids'] ?? []),
            ]);

            $studentIds = $data['student_ids'] ?? [];

            if (empty($studentIds) && $applicant->isSiswa() && $applicant->student) {
                $studentIds = [$applicant->student->id];
            }

            foreach (array_unique($studentIds) as $studentId) {
                $dispensation->recipients()->create(['student_id' => $studentId, 'status' => 'PENDING']);
            }

            if ($file) {
                $this->storeAttachment($dispensation, $applicant, $file);
            }

            $this->approvals->log($dispensation, $applicant, 'CREATED', null, $dispensation->status, 'Surat izin siswa dibuat.');

            if ($applicant->isGuru()) {
                $dispensation->approvals()->create([
                    'reviewer_id' => $applicant->id,
                    'stage' => 'GURU',
                    'status' => 'APPROVED',
                    'notes' => 'Dibuat langsung oleh Guru (otomatis terkonfirmasi).',
                    'reviewed_at' => now(),
                ]);
                $dispensation->update(['status' => Dispensation::STATUS_TEACHER_VERIFIED]);
                $this->approvals->log($dispensation, $applicant, 'GURU_VERIFY', Dispensation::STATUS_SUBMITTED, $dispensation->status, 'Otomatis terkonfirmasi karena dibuat oleh Guru.');
                $this->notifications->notifyTeacherVerified($dispensation->fresh());
            } elseif ($applicant->isGuruPiket()) {
                $dispensation->approvals()->create([
                    'reviewer_id' => $applicant->id,
                    'stage' => 'GURU_PIKET',
                    'status' => 'APPROVED',
                    'notes' => 'Dibuat dan disetujui langsung oleh Guru Piket.',
                    'reviewed_at' => now(),
                ]);
                $dispensation->update(['status' => Dispensation::STATUS_APPROVED]);
                $this->approvals->log($dispensation, $applicant, 'PIKET_APPROVE', Dispensation::STATUS_SUBMITTED, $dispensation->status, 'Surat izin dibuat dan disetujui langsung oleh Guru Piket.');
                $this->notifications->notifyPicketDecision($dispensation->fresh(['type', 'picketAssignment.teacher.user']), true);
            } else {
                $this->notifications->notifyStudentSubmitted($dispensation);
            }

            return $dispensation->fresh();
        });
    }

    /**
     * Surat dispensasi siswa (kegiatan, acara, event, pengayaan, perlombaan):
     * - Siswa atau Wali Kelas -> Pembina Ekstrakurikuler / Guru Pembimbing terkait (SUBMITTED) -> Tata Usaha (ADMIN_REVIEW) -> Disetujui (APPROVED).
     * - Guru Pembimbing / Pembina membuat sendiri -> langsung ke Tata Usaha (ADMIN_REVIEW) -> Disetujui (APPROVED).
     * - Tata Usaha -> langsung disetujui (APPROVED).
     * - Wali Kelas siswa terkait menerima notifikasi dan salinan data dispensasi tanpa memblokir alur.
     */
    public function createStudentDispensation(User $applicant, array $data, ?UploadedFile $file = null): Dispensation
    {
        return DB::transaction(function () use ($applicant, $data, $file) {
            $typeName = DispensationType::query()->whereKey($data['type_id'])->value('name');
            $candidateNames = collect([$typeName, $data['other_type'] ?? null])
                ->filter()
                ->map(fn (string $name): string => mb_strtolower(trim($name)))
                ->unique()
                ->values();
            $isExtracurricularType = mb_strtolower(trim((string) $typeName)) === 'ekstrakurikuler';

            if ($isExtracurricularType) {
                $responsibleTeacherIds = TeacherAssignment::activeExtracurricularAssignments(
                    $data['extracurricular_activity'],
                    Carbon::parse($data['date_start']),
                )->pluck('teacher_id')->unique()->values();
            } elseif (filled($data['responsible_teacher_id'] ?? null)) {
                $responsibleTeacherIds = collect([(int) $data['responsible_teacher_id']]);
            } else {
                $responsibleTeacherIds = TeacherAssignment::query()
                    ->where('assignment_type', TeacherAssignment::TYPE_EXTRACURRICULAR)
                    ->where('is_active', true)
                    ->where(function ($query) use ($candidateNames): void {
                        foreach ($candidateNames as $name) {
                            $query->orWhereRaw('LOWER(activity_name) = ?', [$name]);
                        }
                    })
                    ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', $data['date_start']))
                    ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $data['date_start']))
                    ->whereHas('teacher', fn ($query) => $query->where('is_active', true))
                    ->pluck('teacher_id')
                    ->map(fn ($id): int => (int) $id);
            }

            $isCreatorAssignedMentor = $applicant->isGuru()
                && $applicant->teacher
                && $responsibleTeacherIds->contains($applicant->teacher->id);

            $initialStatus = ($applicant->isAdmin() || $isCreatorAssignedMentor)
                ? Dispensation::STATUS_ADMIN_REVIEW
                : Dispensation::STATUS_SUBMITTED;

            $dispensation = Dispensation::create([
                'applicant_user_id' => $applicant->id,
                'type_id' => $data['type_id'],
                'letter_kind' => Dispensation::KIND_STUDENT_DISPENSATION,
                'other_type' => $data['extracurricular_activity'] ?? $data['other_type'] ?? null,
                'title' => $data['title'],
                'reason' => $data['reason'] ?? null,
                'date_start' => $data['date_start'],
                'date_end' => $data['date_end'] ?? null,
                'time_start' => $data['time_start'] ?? null,
                'time_end' => $data['time_end'] ?? null,
                'location' => $data['location'] ?? null,
                'destination' => $data['destination'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => $initialStatus,
                'signature_details' => $this->signatureDetails(
                    $data['signatory_ids'] ?? [],
                    $data['signatory_assignment_ids'] ?? [],
                    $data['date_start'],
                ),
            ]);

            $studentIds = collect($data['student_ids'] ?? []);

            if ($applicant->isSiswa() && $applicant->student) {
                $studentIds = $studentIds->prepend($applicant->student->id);
            }

            foreach ($studentIds->filter()->unique() as $studentId) {
                $dispensation->recipients()->create(['student_id' => $studentId, 'status' => 'PENDING']);
            }

            foreach ($responsibleTeacherIds->unique() as $teacherId) {
                $dispensation->responsibles()->create([
                    'teacher_id' => $teacherId,
                    'responsibility_type' => 'PEMBIMBING',
                ]);
            }

            if ($file) {
                $this->storeAttachment($dispensation, $applicant, $file);
            }

            $this->approvals->log($dispensation, $applicant, 'CREATED', null, $dispensation->status, 'Pengajuan dispensasi kegiatan/perlombaan siswa dibuat.');

            if ($applicant->isAdmin()) {
                $this->approvals->adminReview($dispensation, $applicant, true, 'Dispensasi siswa dibuat dan disetujui Tata Usaha.');
            } elseif ($isCreatorAssignedMentor) {
                $dispensation->approvals()->create([
                    'reviewer_id' => $applicant->id,
                    'stage' => 'PEMBINA',
                    'status' => 'APPROVED',
                    'notes' => 'Dibuat langsung oleh Pembina Ekstrakurikuler / Guru Pembimbing.',
                    'reviewed_at' => now(),
                ]);
                $this->approvals->log(
                    $dispensation,
                    $applicant,
                    'PEMBINA_VERIFY',
                    Dispensation::STATUS_SUBMITTED,
                    Dispensation::STATUS_ADMIN_REVIEW,
                    'Otomatis terverifikasi karena dibuat oleh Pembina / Guru Pembimbing.',
                );
                $this->notifications->notifyStudentDispensationReadyForAdmin($dispensation->fresh());
            } else {
                $this->notifications->notifyStudentDispensationSubmitted($dispensation->fresh());
            }

            return $dispensation->fresh();
        });
    }

    /**
     * Dispensasi / Surat Izin Guru (keperluan pribadi/sosial, mis. menjenguk):
     * - Guru -> langsung ke Tata Usaha (ADMIN_REVIEW), tanpa Guru Piket.
     * - Tata Usaha -> langsung disetujui (APPROVED).
     */
    public function createTeacherPermit(User $applicant, array $data, ?UploadedFile $file = null): Dispensation
    {
        return DB::transaction(function () use ($applicant, $data, $file) {
            $dispensation = Dispensation::create([
                'applicant_user_id' => $data['teacher_user_id'] ?? $applicant->id,
                'type_id' => $data['type_id'],
                'letter_kind' => Dispensation::KIND_TEACHER_PERMIT,
                'other_type' => $data['other_type'] ?? null,
                'title' => $data['title'],
                'reason' => $data['reason'] ?? null,
                'date_start' => $data['date_start'],
                'date_end' => $data['date_end'] ?? null,
                'time_start' => $data['time_start'] ?? null,
                'time_end' => $data['time_end'] ?? null,
                'location' => $data['location'] ?? null,
                'destination' => $data['destination'] ?? null,
                'address' => $data['address'] ?? null,
                'missed_classes' => $data['missed_classes'] ?? null,
                'status' => Dispensation::STATUS_ADMIN_REVIEW,
                'signature_details' => $this->signatureDetails(
                    $data['signatory_ids'] ?? [],
                    $data['signatory_assignment_ids'] ?? [],
                    $data['date_start'],
                ),
            ]);

            if (! empty($data['teacher_id'])) {
                $dispensation->responsibles()->create([
                    'teacher_id' => $data['teacher_id'],
                    'responsibility_type' => 'PENGAJU',
                ]);
            } elseif ($applicant->teacher) {
                $dispensation->responsibles()->create([
                    'teacher_id' => $applicant->teacher->id,
                    'responsibility_type' => 'PENGAJU',
                ]);
            }

            if ($file) {
                $this->storeAttachment($dispensation, $applicant, $file);
            }

            $this->approvals->log($dispensation, $applicant, 'CREATED', null, $dispensation->status, 'Surat izin / dispensasi guru dibuat.');

            if ($applicant->isAdmin()) {
                $this->approvals->adminReview($dispensation, $applicant, true, 'Dispensasi guru dibuat dan disetujui Tata Usaha.');
            } else {
                $this->notifications->notifyTeacherDispensationSubmitted($dispensation);
            }

            return $dispensation->fresh();
        });
    }

    /**
     * Surat Tugas Guru mengantar/mendampingi murid lomba atau acara (+ daftar siswa peserta):
     * - Guru -> langsung ke Tata Usaha (ADMIN_REVIEW), tanpa Guru Piket.
     * - Tata Usaha -> langsung disetujui (APPROVED).
     * - Siswa yang tercantum otomatis mendapatkannya di akun masing-masing.
     */
    public function createActivity(User $applicant, array $data, ?UploadedFile $file = null): Dispensation
    {
        return DB::transaction(function () use ($applicant, $data, $file) {
            $dispensation = Dispensation::create([
                'applicant_user_id' => $applicant->id,
                'type_id' => $data['type_id'],
                'letter_kind' => Dispensation::KIND_TEACHER_DUTY,
                'other_type' => $data['other_type'] ?? null,
                'title' => $data['title'],
                'reason' => $data['reason'] ?? null,
                'date_start' => $data['date_start'],
                'date_end' => $data['date_end'] ?? null,
                'time_start' => $data['time_start'] ?? null,
                'time_end' => $data['time_end'] ?? null,
                'location' => $data['location'] ?? null,
                'destination' => $data['destination'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => Dispensation::STATUS_ADMIN_REVIEW,
                'signature_details' => $this->signatureDetails(
                    $data['signatory_ids'] ?? [],
                    $data['signatory_assignment_ids'] ?? [],
                    $data['date_start'],
                ),
            ]);

            foreach (array_unique($data['student_ids'] ?? []) as $studentId) {
                $dispensation->recipients()->create(['student_id' => $studentId, 'status' => 'PENDING']);
            }

            foreach ($data['responsibles'] ?? [] as $resp) {
                if (empty($resp['teacher_id'])) {
                    continue;
                }

                $dispensation->responsibles()->create([
                    'teacher_id' => $resp['teacher_id'],
                    'responsibility_type' => $resp['responsibility_type'],
                    'notes' => $resp['notes'] ?? null,
                ]);
            }

            if ($file) {
                $this->storeAttachment($dispensation, $applicant, $file);
            }

            $this->approvals->log($dispensation, $applicant, 'CREATED', null, $dispensation->status, 'Surat tugas & dispensasi kegiatan dibuat.');

            if ($applicant->isAdmin()) {
                $this->approvals->adminReview($dispensation, $applicant, true, 'Surat tugas dibuat dan disetujui Tata Usaha.');
            } else {
                $this->notifications->notifyTeacherDispensationSubmitted($dispensation);
            }

            return $dispensation->fresh();
        });
    }

    public function storeAttachment(Dispensation $dispensation, User $uploader, UploadedFile $file): DispensationAttachment
    {
        $path = $file->store('dispensations/'.$dispensation->id, 'public');

        return $dispensation->attachments()->create([
            'uploaded_by' => $uploader->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getClientMimeType() ?? $file->getClientOriginalExtension(),
            'file_size' => $file->getSize(),
        ]);
    }

    /**
     * @param  array<int, int|string>  $signatoryIds
     * @return array<int, array{position: string, name: string}>
     */
    private function signatureDetails(array $signatoryIds, array $assignmentIds = [], ?string $date = null): array
    {
        $details = [];

        if ($signatoryIds !== []) {
            $signatories = SchoolSignatory::query()
                ->whereIn('id', $signatoryIds)
                ->get()
                ->keyBy('id');

            $details = collect($signatoryIds)
                ->map(fn (int|string $id): ?array => $signatories->has($id)
                    ? [
                        'position' => $signatories->get($id)->position,
                        'name' => $signatories->get($id)->name,
                    ]
                    : null)
                ->filter()
                ->values()
                ->all();
        }

        if ($assignmentIds !== []) {
            $assignments = TeacherAssignment::activeSignatoryAssignments(
                $date ? Carbon::parse($date) : today()
            )->whereIn('id', $assignmentIds);

            foreach ($assignments as $assignment) {
                $position = match ($assignment->assignment_type) {
                    TeacherAssignment::TYPE_HOMEROOM => 'Wali Kelas'.($assignment->class ? ' '.$assignment->class->name : ''),
                    TeacherAssignment::TYPE_DUTY => 'Guru Piket'.($assignment->day_of_week ? ' '.$assignment->day_of_week : ''),
                    TeacherAssignment::TYPE_EXTRACURRICULAR => 'Pembina Ekstrakurikuler'.($assignment->activity_name ? ' '.$assignment->activity_name : ''),
                    default => $assignment->teacher->position ?: 'Penugasan Guru',
                };

                $details[] = [
                    'position' => $position,
                    'name' => $assignment->teacher->user->name,
                ];
            }
        }

        return collect($details)
            ->unique(fn (array $detail): string => mb_strtolower($detail['position'].'|'.$detail['name']))
            ->values()
            ->all();
    }
}
