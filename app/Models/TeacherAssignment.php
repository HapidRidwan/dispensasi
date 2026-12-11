<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherAssignment extends Model
{
    public const TYPE_HOMEROOM = 'HOMEROOM';

    public const TYPE_DUTY = 'DUTY';

    public const TYPE_EXTRACURRICULAR = 'EXTRACURRICULAR';

    public const TYPE_OTHER = 'OTHER';

    protected $fillable = [
        'teacher_id',
        'class_id',
        'assignment_type',
        'activity_name',
        'day_of_week',
        'start_time',
        'end_time',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function isScheduledOn(CarbonInterface $date): bool
    {
        $days = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        return $this->assignment_type === self::TYPE_DUTY
            && $this->is_active
            && $this->day_of_week === $days[$date->dayOfWeekIso]
            && (! $this->start_date || $date->greaterThanOrEqualTo($this->start_date))
            && (! $this->end_date || $date->lessThanOrEqualTo($this->end_date));
    }

    /**
     * @return Collection<int, self>
     */
    public static function activePicketsForDate(CarbonInterface $date): Collection
    {
        $days = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $dayName = $days[$date->dayOfWeekIso];

        return self::query()
            ->with('teacher.user')
            ->where('assignment_type', self::TYPE_DUTY)
            ->where('is_active', true)
            ->where('day_of_week', $dayName)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', $date->toDateString()))
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $date->toDateString()))
            ->whereHas('teacher', fn ($teacher) => $teacher->where('is_active', true))
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();
    }

    public static function activePicketForDate(CarbonInterface $date): ?self
    {
        return self::activePicketsForDate($date)->first();
    }

    /**
     * @return Collection<int, self>
     */
    public static function activeSignatoryAssignments(?CarbonInterface $date = null): Collection
    {
        $query = self::query()
            ->with(['teacher.user', 'class'])
            ->where('is_active', true)
            ->whereHas('teacher', fn ($teacher) => $teacher->where('is_active', true))
            ->orderBy('assignment_type')
            ->orderBy('class_id')
            ->orderBy('activity_name');

        if ($date !== null) {
            $targetDate = $date->toDateString();
            $query
                ->where(fn ($assignments) => $assignments->whereNull('start_date')->orWhereDate('start_date', '<=', $targetDate))
                ->where(fn ($assignments) => $assignments->whereNull('end_date')->orWhereDate('end_date', '>=', $targetDate));
        }

        return $query->get();
    }

    public function assignmentTypeLabel(): string
    {
        return match ($this->assignment_type) {
            self::TYPE_HOMEROOM => 'Wali Kelas',
            self::TYPE_DUTY => 'Guru Piket',
            self::TYPE_EXTRACURRICULAR => 'Pembina Ekstrakurikuler',
            default => 'Lainnya',
        };
    }

    /**
     * @return Collection<int, self>
     */
    public static function activeExtracurricularAssignments(?string $activityName = null, ?CarbonInterface $date = null): Collection
    {
        $targetDate = ($date ?? today())->toDateString();

        return self::query()
            ->with('teacher.user')
            ->where('assignment_type', self::TYPE_EXTRACURRICULAR)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', $targetDate))
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $targetDate))
            ->whereHas('teacher', fn ($teacher) => $teacher->where('is_active', true))
            ->when(filled($activityName), function ($query) use ($activityName): void {
                $normalized = mb_strtolower(trim((string) $activityName));
                $query->whereRaw('LOWER(activity_name) = ?', [$normalized]);
            })
            ->orderBy('activity_name')
            ->orderBy('id')
            ->get();
    }
}
