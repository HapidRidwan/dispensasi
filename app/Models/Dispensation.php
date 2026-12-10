<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Dispensation extends Model
{
    public const KIND_STUDENT_PERMIT = 'STUDENT_PERMIT';

    public const KIND_STUDENT_DISPENSATION = 'STUDENT_DISPENSATION';

    public const KIND_TEACHER_PERMIT = 'TEACHER_PERMIT';

    public const KIND_TEACHER_DUTY = 'TEACHER_DUTY';

    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_SUBMITTED = 'SUBMITTED';

    public const STATUS_TEACHER_VERIFIED = 'TEACHER_VERIFIED';

    public const STATUS_ADMIN_REVIEW = 'ADMIN_REVIEW';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_PDF_GENERATED = 'PDF_GENERATED';

    public const STATUS_WAITING_ENDORSEMENT = 'WAITING_ENDORSEMENT';

    public const STATUS_FINALIZED = 'FINALIZED';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_REJECTED = 'REJECTED';

    protected $fillable = [
        'applicant_user_id',
        'type_id',
        'letter_kind',
        'picket_assignment_id',
        'security_name',
        'permit_direction',
        'other_type',
        'title',
        'reason',
        'date_start',
        'date_end',
        'time_start',
        'time_end',
        'location',
        'destination',
        'address',
        'missed_classes',
        'status',
        'rejection_reason',
        'document_number',
        'signature_details',
    ];

    protected function casts(): array
    {
        return [
            'date_start' => 'date',
            'date_end' => 'date',
            'signature_details' => 'array',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_user_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(DispensationType::class, 'type_id');
    }

    public function picketAssignment(): BelongsTo
    {
        return $this->belongsTo(TeacherAssignment::class, 'picket_assignment_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(DispensationRecipient::class);
    }

    public function responsibles(): HasMany
    {
        return $this->hasMany(DispensationResponsible::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DispensationAttachment::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(DispensationApproval::class);
    }

    public function document(): HasOne
    {
        return $this->hasOne(Document::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DispensationLog::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(DispensationAttendance::class);
    }

    public function isStudentPermit(): bool
    {
        return ($this->letter_kind ?? self::KIND_STUDENT_PERMIT) === self::KIND_STUDENT_PERMIT;
    }

    public function isStudentDispensation(): bool
    {
        return $this->letter_kind === self::KIND_STUDENT_DISPENSATION;
    }

    public function isPembinaPending(): bool
    {
        return $this->isStudentDispensation() && $this->status === self::STATUS_SUBMITTED;
    }

    public function isReadyForPrint(): bool
    {
        return in_array($this->status, [
            self::STATUS_APPROVED,
            self::STATUS_PDF_GENERATED,
            self::STATUS_WAITING_ENDORSEMENT,
            self::STATUS_FINALIZED,
            self::STATUS_COMPLETED,
        ], true);
    }

    public function letterKindLabel(): string
    {
        return match ($this->letter_kind) {
            self::KIND_STUDENT_PERMIT => 'Surat Izin Siswa',
            self::KIND_STUDENT_DISPENSATION => 'Surat Dispensasi Siswa',
            self::KIND_TEACHER_PERMIT => 'Surat Izin / Dispensasi Guru',
            self::KIND_TEACHER_DUTY => 'Surat Tugas Guru',
            default => 'Surat Izin Siswa',
        };
    }

    public function resolvedPicketAssignment(): ?TeacherAssignment
    {
        if ($this->picketAssignment) {
            return $this->picketAssignment;
        }

        if ($this->date_start) {
            return TeacherAssignment::activePicketForDate($this->date_start);
        }

        return null;
    }
}
