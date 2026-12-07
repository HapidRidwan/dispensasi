<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $fillable = [
        'user_id',
        'nip',
        'phone',
        'position',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', today()))
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()));
    }

    public function responsibles(): HasMany
    {
        return $this->hasMany(DispensationResponsible::class);
    }

    /**
     * @return array<int, string>
     */
    public static function positionOptions(): array
    {
        return [
            'Guru',
            'Wali Kelas',
            'Pembina Ekstrakurikuler',
            'Guru Piket',
            'Wakil Kepala Sekolah',
            'Kepala Sekolah',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function roleLabelsSummary(): array
    {
        $labels = [];

        if (filled($this->position)) {
            $labels[] = $this->position;
        }

        $assignments = $this->relationLoaded('assignments')
            ? $this->assignments->where('is_active', true)
            : $this->activeAssignments()->with('class')->get();

        foreach ($assignments as $assignment) {
            $labels[] = match ($assignment->assignment_type) {
                TeacherAssignment::TYPE_HOMEROOM => 'Wali Kelas'.($assignment->class ? ' ('.$assignment->class->name.')' : ''),
                TeacherAssignment::TYPE_EXTRACURRICULAR => 'Pembina Ekstrakurikuler'.($assignment->activity_name ? ' ('.$assignment->activity_name.')' : ''),
                TeacherAssignment::TYPE_DUTY => 'Guru Piket ('.$assignment->day_of_week.')',
                default => 'Penugasan Lainnya',
            };
        }

        return array_values(array_unique($labels));
    }
}
