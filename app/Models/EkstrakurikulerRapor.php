<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EkstrakurikulerRapor extends Model
{
    protected $table = 'ekstrakurikuler_rapors';

    protected $fillable = [
        'siswa_id',
        'semester_id',
        'kelas_akademik_id',
        'nama_ekskul',
        'predikat',
        'keterangan',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function kelasAkademik(): BelongsTo
    {
        return $this->belongsTo(KelasAkademik::class);
    }
}
