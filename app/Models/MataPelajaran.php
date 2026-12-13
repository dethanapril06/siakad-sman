<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    protected $table = 'mata_pelajarans';

    protected $fillable = [
        'kode',
        'nama',
        'kelompok',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getKelompokLabelAttribute(): string
    {
        $raw = strtolower(trim((string) $this->kelompok));

        return match (true) {
            in_array($raw, ['peminatan', 'pilihan', 'b'], true) => 'Kelompok Mata Pelajaran Pilihan / Peminatan',
            in_array($raw, ['mulok', 'muatan_lokal', 'muatan lokal', 'c'], true) => 'Muatan Lokal',
            default => 'Kelompok Mata Pelajaran Umum',
        };
    }

    public function getKelompokKeyAttribute(): string
    {
        $raw = strtolower(trim((string) $this->kelompok));

        return match (true) {
            in_array($raw, ['peminatan', 'pilihan', 'b'], true) => 'peminatan',
            in_array($raw, ['mulok', 'muatan_lokal', 'muatan lokal', 'c'], true) => 'mulok',
            default => 'umum',
        };
    }

    public function mengajars(): HasMany
    {
        return $this->hasMany(Mengajar::class);
    }

    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }
}