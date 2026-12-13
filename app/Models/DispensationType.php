<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DispensationType extends Model
{
    public const CATEGORY_STUDENT = 'STUDENT';

    public const CATEGORY_ACTIVITY = 'ACTIVITY';

    public const CATEGORY_TEACHER = 'TEACHER';

    protected $fillable = [
        'name',
        'category',
        'parent_id',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function dispensations(): HasMany
    {
        return $this->hasMany(Dispensation::class, 'type_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            self::CATEGORY_STUDENT => 'Izin Siswa',
            self::CATEGORY_ACTIVITY => 'Dispensasi / Kegiatan',
            self::CATEGORY_TEACHER => 'Dispensasi Guru',
            default => $this->category,
        };
    }
}
