<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\AnggotaKelas;
use App\Models\CatatanWaliKelas;
use App\Models\EkstrakurikulerRapor;
use App\Models\Guru;
use App\Models\JenisNilai;
use App\Models\KelasAkademik;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Semester;
use App\Models\Siswa;
use Illuminate\Support\Collection;

class RaporService
{
    public const KKM = 75;

    public function getBobot(): array
    {
        $bobotMap = JenisNilai::getBobotMap();

        return ! empty($bobotMap) ? $bobotMap : [
            'NH' => 20,
            'TUGAS' => 20,
            'KTR' => 20,
            'UTS' => 20,
            'UAS' => 20,
        ];
    }

    /**
     * Mengambil data rapor lengkap untuk 1 siswa pada semester tertentu.
     */
    public function getRaporSiswa(
        Siswa $siswa,
        ?int $semesterId = null,
        ?int $kelasAkademikId = null
    ): array {
        $semester = $semesterId
            ? Semester::with('tahunAkademik')->find($semesterId)
            : Semester::aktif()->with('tahunAkademik')->first();

        $anggotaKelas = AnggotaKelas::with([
            'kelasAkademik.kelas.jurusan',
            'kelasAkademik.waliKelas',
            'kelasAkademik.tahunAkademik',
        ])
            ->where('siswa_id', $siswa->id)
            ->when($kelasAkademikId, fn ($q) => $q->where('kelas_akademik_id', $kelasAkademikId))
            ->when(
                ! $kelasAkademikId && $semester,
                fn ($q) => $q->whereHas(
                    'kelasAkademik',
                    fn ($sq) => $sq->where('tahun_akademik_id', $semester->tahun_akademik_id)
                )
            )
            ->latest('id')
            ->first();

        $kelasAkademik = $anggotaKelas?->kelasAkademik;

        if (! $kelasAkademik || ! $semester) {
            return [];
        }

        $raporKelas = $this->getRaporKelas($kelasAkademik->id, $semester->id);

        foreach ($raporKelas as $payload) {
            if ($payload['siswa']->id === $siswa->id) {
                return $payload;
            }
        }

        return [];
    }

    /**
     * Mengambil data rapor lengkap untuk seluruh siswa dalam 1 kelas akademik (tanpa N+1 query).
     */
    public function getRaporKelas(int $kelasAkademikId, int $semesterId): array
    {
        $kelasAkademik = KelasAkademik::with([
            'kelas.jurusan',
            'waliKelas',
            'tahunAkademik',
        ])->findOrFail($kelasAkademikId);

        $semester = Semester::with('tahunAkademik')->findOrFail($semesterId);

        $anggotaKelas = AnggotaKelas::with('siswa')
            ->where('kelas_akademik_id', $kelasAkademikId)
            ->get()
            ->filter(fn (AnggotaKelas $a) => $a->siswa !== null)
            ->sortBy(fn (AnggotaKelas $a) => $a->siswa->nama)
            ->values();

        if ($anggotaKelas->isEmpty()) {
            return [];
        }

        $siswaIds = $anggotaKelas->pluck('siswa_id');

        $mataPelajarans = MataPelajaran::whereHas(
            'mengajars',
            fn ($query) => $query
                ->where('kelas_akademik_id', $kelasAkademikId)
                ->where('semester_id', $semesterId)
        )
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $nilaisBySiswa = Nilai::with(['penilaian.jenisNilai', 'penilaian.mengajar'])
            ->whereIn('siswa_id', $siswaIds)
            ->whereHas(
                'penilaian.mengajar',
                fn ($query) => $query
                    ->where('kelas_akademik_id', $kelasAkademikId)
                    ->where('semester_id', $semesterId)
            )
            ->get()
            ->groupBy('siswa_id');

        $absensisBySiswa = Absensi::with('pertemuan:id,mengajar_id,tanggal')
            ->whereIn('siswa_id', $siswaIds)
            ->whereHas(
                'pertemuan.mengajar',
                fn ($query) => $query
                    ->where('kelas_akademik_id', $kelasAkademikId)
                    ->where('semester_id', $semesterId)
            )
            ->get(['id', 'pertemuan_id', 'siswa_id', 'status'])
            ->groupBy('siswa_id');

        $catatansBySiswa = CatatanWaliKelas::whereIn('siswa_id', $siswaIds)
            ->where('kelas_akademik_id', $kelasAkademikId)
            ->where('semester_id', $semesterId)
            ->get()
            ->keyBy('siswa_id');

        $ekskulsBySiswa = EkstrakurikulerRapor::whereIn('siswa_id', $siswaIds)
            ->where('kelas_akademik_id', $kelasAkademikId)
            ->where('semester_id', $semesterId)
            ->orderBy('id')
            ->get()
            ->groupBy('siswa_id');

        $bobotMap = $this->getBobot();
        $kepalaSekolah = $this->getKepalaSekolah();
        $fase = $this->getFase($kelasAkademik->kelas?->tingkat);
        $semesterLabel = $this->getSemesterLabel($semester);

        $rawPayloads = $anggotaKelas->map(function (AnggotaKelas $anggota) use (
            $kelasAkademik,
            $semester,
            $mataPelajarans,
            $nilaisBySiswa,
            $absensisBySiswa,
            $catatansBySiswa,
            $ekskulsBySiswa,
            $bobotMap,
            $kepalaSekolah,
            $fase,
            $semesterLabel
        ) {
            $siswa = $anggota->siswa;
            $nilaiSiswa = $nilaisBySiswa->get($siswa->id, collect());
            $absensiSiswa = $absensisBySiswa->get($siswa->id, collect());
            $catatanWali = $catatansBySiswa->get($siswa->id);
            $ekstrakurikulers = $ekskulsBySiswa->get($siswa->id, collect());

            $nilaiMapel = $this->buildNilaiMapel($mataPelajarans, $nilaiSiswa, $bobotMap);
            $nilaiKelompok = $this->groupNilaiMapel($nilaiMapel);

            $nilaiAkhirList = $nilaiMapel->pluck('nilai_akhir')->filter(fn ($v) => $v !== null);
            $rataRata = $nilaiAkhirList->isNotEmpty() ? round((float) $nilaiAkhirList->avg(), 2) : null;
            $totalNilai = $nilaiAkhirList->isNotEmpty() ? round((float) $nilaiAkhirList->sum(), 2) : 0.0;

            $presensi = $this->buildPresensiFromCollection($absensiSiswa, $catatanWali);

            return [
                'siswa' => $siswa,
                'kelasAkademik' => $kelasAkademik,
                'semester' => $semester,
                'fase' => $fase,
                'semesterLabel' => $semesterLabel,
                'mataPelajarans' => $mataPelajarans,
                'nilaiMapel' => $nilaiMapel,
                'nilaiKelompok' => $nilaiKelompok,
                'rataRata' => $rataRata,
                'totalNilai' => $totalNilai,
                'presensi' => $presensi,
                'catatanWali' => $catatanWali,
                'ekstrakurikulers' => $ekstrakurikulers,
                'kepalaSekolah' => $kepalaSekolah,
            ];
        });

        // Hitung peringkat berdasarkan rata-rata nilai tertinggi
        $rankedIds = $rawPayloads
            ->sortByDesc(fn (array $p) => $p['rataRata'] ?? -1)
            ->values()
            ->pluck('siswa.id')
            ->flip();

        $totalSiswa = $rawPayloads->count();

        return $rawPayloads->map(function (array $payload) use ($rankedIds, $totalSiswa) {
            $rankIndex = $rankedIds->get($payload['siswa']->id);
            $payload['peringkat'] = ($payload['rataRata'] !== null && $rankIndex !== null)
                ? $rankIndex + 1
                : null;
            $payload['totalSiswa'] = $totalSiswa;

            return $payload;
        })->all();
    }

    /**
     * Mengambil ledger nilai lengkap untuk 1 rombel/kelas akademik (diurutkan berdasarkan peringkat).
     */
    public function getLedgerKelas(int $kelasAkademikId, int $semesterId): array
    {
        $raporKelas = $this->getRaporKelas($kelasAkademikId, $semesterId);

        return collect($raporKelas)
            ->map(function (array $payload) {
                $nilaiMapelKeyed = $payload['nilaiMapel']->mapWithKeys(fn (array $item) => [
                    $item['mata_pelajaran']->id => [
                        'nilai_akhir' => $item['nilai_akhir'],
                        'nilai_akhir_bulat' => $item['nilai_akhir_bulat'],
                        'predikat' => $item['predikat'],
                    ],
                ]);

                return [
                    'siswa' => $payload['siswa'],
                    'nilai_mapel' => $nilaiMapelKeyed,
                    'total_nilai' => $payload['totalNilai'],
                    'rata_rata' => $payload['rataRata'] ?? 0,
                    'presensi' => $payload['presensi'],
                    'catatan_wali' => $payload['catatanWali'],
                    'ekskul_count' => $payload['ekstrakurikulers']->count(),
                ];
            })
            ->sortByDesc('rata_rata')
            ->values()
            ->all();
    }

    /**
     * Rekap presensi siswa berdasarkan jumlah hari unik (tanggal pertemuan).
     */
    public function getPresensiSiswa(
        int $siswaId,
        int $kelasAkademikId,
        int $semesterId,
        ?CatatanWaliKelas $catatanWali = null
    ): array {
        $absensis = Absensi::with('pertemuan:id,mengajar_id,tanggal')
            ->where('siswa_id', $siswaId)
            ->whereHas(
                'pertemuan.mengajar',
                fn ($query) => $query
                    ->where('kelas_akademik_id', $kelasAkademikId)
                    ->where('semester_id', $semesterId)
            )
            ->get(['id', 'pertemuan_id', 'siswa_id', 'status']);

        $catatanWali ??= CatatanWaliKelas::where('siswa_id', $siswaId)
            ->where('kelas_akademik_id', $kelasAkademikId)
            ->where('semester_id', $semesterId)
            ->first();

        return $this->buildPresensiFromCollection($absensis, $catatanWali);
    }

    private function buildNilaiMapel(Collection $mataPelajarans, Collection $nilais, array $bobotMap): Collection
    {
        return $mataPelajarans->map(function (MataPelajaran $mapel) use ($nilais, $bobotMap) {
            $nilaiSiswaMapel = $nilais->filter(
                fn (Nilai $n) => $n->penilaian?->mengajar?->mata_pelajaran_id === $mapel->id
            );

            $nilaiHarian = $this->averageByJenis($nilaiSiswaMapel, 'NH');
            $nilaiTugas = $this->averageByJenis($nilaiSiswaMapel, 'TUGAS');
            $nilaiKeterampilan = $this->averageByJenis($nilaiSiswaMapel, 'KTR');
            $nilaiUts = $this->averageByJenis($nilaiSiswaMapel, 'UTS');
            $nilaiUas = $this->averageByJenis($nilaiSiswaMapel, 'UAS');

            $nilaiAkhir = $this->calculateWeightedAverage([
                'NH' => $nilaiHarian,
                'TUGAS' => $nilaiTugas,
                'KTR' => $nilaiKeterampilan,
                'UTS' => $nilaiUts,
                'UAS' => $nilaiUas,
            ], $bobotMap);

            $nilaiAkhirBulat = $nilaiAkhir !== null ? (int) round($nilaiAkhir) : null;
            $predikat = $this->getPredikat($nilaiAkhir);
            $capaian = $this->getCapaianKompetensi($mapel->nama, $nilaiAkhir, $predikat);

            return [
                'mata_pelajaran' => $mapel,
                'kelompok_key' => $mapel->kelompok_key,
                'kelompok_label' => $mapel->kelompok_label,
                'kkm' => self::KKM,
                'nilai_harian' => $nilaiHarian,
                'nilai_tugas' => $nilaiTugas,
                'nilai_keterampilan' => $nilaiKeterampilan,
                'nilai_uts' => $nilaiUts,
                'nilai_uas' => $nilaiUas,
                'nilai_akhir' => $nilaiAkhir,
                'nilai_akhir_bulat' => $nilaiAkhirBulat,
                'predikat' => $predikat,
                'keterangan' => $nilaiAkhir === null
                    ? 'Belum Tuntas'
                    : ($nilaiAkhir >= self::KKM ? 'Tuntas' : 'Belum Tuntas'),
                'capaian_kompetensi' => $capaian,
            ];
        });
    }

    /**
     * Mengelompokkan nilai mata pelajaran ke dalam struktur Rapor SMA (Kelompok Umum, Pilihan/Peminatan, Muatan Lokal).
     */
    private function groupNilaiMapel(Collection $nilaiMapel): array
    {
        $definitions = [
            'umum' => 'Kelompok Mata Pelajaran Umum',
            'peminatan' => 'Kelompok Mata Pelajaran Pilihan / Peminatan',
            'mulok' => 'Muatan Lokal',
        ];

        $groups = [];
        $letters = ['A', 'B', 'C'];
        $letterIndex = 0;

        foreach ($definitions as $key => $label) {
            $items = $nilaiMapel->where('kelompok_key', $key)->values();

            if ($items->isEmpty()) {
                continue;
            }

            $prefix = $letters[$letterIndex] ?? '';
            $groups[] = [
                'key' => $key,
                'title' => $prefix ? "{$prefix}. {$label}" : $label,
                'label' => $label,
                'items' => $items,
            ];
            $letterIndex++;
        }

        return $groups;
    }

    private function buildPresensiFromCollection(Collection $absensis, ?CatatanWaliKelas $catatanWali = null): array
    {
        $countDistinctDays = function (string $status) use ($absensis): int {
            return $absensis
                ->where('status', $status)
                ->map(fn (Absensi $a) => $a->pertemuan?->tanggal?->format('Y-m-d') ?? "id-{$a->id}")
                ->unique()
                ->count();
        };

        $hadirAuto = $countDistinctDays('hadir');
        $terlambatAuto = $countDistinctDays('terlambat');
        $sakitAuto = $countDistinctDays('sakit');
        $izinAuto = $countDistinctDays('izin');
        $alpaAuto = $countDistinctDays('alpa');

        return [
            'hadir' => $hadirAuto,
            'terlambat' => $terlambatAuto,
            'sakit_auto' => $sakitAuto,
            'izin_auto' => $izinAuto,
            'alpa_auto' => $alpaAuto,
            'sakit' => $catatanWali?->sakit_override !== null ? (int) $catatanWali->sakit_override : $sakitAuto,
            'izin' => $catatanWali?->izin_override !== null ? (int) $catatanWali->izin_override : $izinAuto,
            'alpa' => $catatanWali?->alpa_override !== null ? (int) $catatanWali->alpa_override : $alpaAuto,
            'total' => $absensis->count(),
        ];
    }

    private function averageByJenis(Collection $nilaiSiswa, string $kode): ?float
    {
        $nilaiJenis = $nilaiSiswa->filter(
            fn (Nilai $nilai) => $nilai->penilaian?->jenisNilai?->kode === $kode
        );

        if ($nilaiJenis->isEmpty()) {
            return null;
        }

        return round((float) $nilaiJenis->avg('nilai'), 2);
    }

    private function calculateWeightedAverage(array $nilai, ?array $bobotMap = null): ?float
    {
        $bobotMap ??= $this->getBobot();
        $totalBobot = 0;
        $totalNilai = 0;

        foreach ($bobotMap as $kode => $bobot) {
            if (! isset($nilai[$kode]) || $nilai[$kode] === null) {
                continue;
            }

            $totalBobot += $bobot;
            $totalNilai += $nilai[$kode] * $bobot;
        }

        if ($totalBobot === 0) {
            return null;
        }

        return round($totalNilai / $totalBobot, 2);
    }

    public function getPredikat(?float $nilai): string
    {
        if ($nilai === null) {
            return '-';
        }

        return match (true) {
            $nilai >= 90 => 'A',
            $nilai >= 80 => 'B',
            $nilai >= 75 => 'C',
            default => 'D',
        };
    }

    public function getCapaianKompetensi(string $mapelNama, ?float $nilai, string $predikat): string
    {
        if ($nilai === null) {
            return 'Belum terdapat penilaian capaian pembelajaran yang tercatat pada semester ini.';
        }

        return match ($predikat) {
            'A' => "Menunjukkan penguasaan yang sangat baik dalam memahami dan menerapkan seluruh tujuan pembelajaran pada mata pelajaran {$mapelNama}.",
            'B' => "Menunjukkan penguasaan yang baik dalam memahami tujuan pembelajaran {$mapelNama}. Perlu penguatan konsistensi pada penerapan analisis materi lanjutan.",
            'C' => "Menunjukkan penguasaan yang cukup dalam memahami kompetensi dasar {$mapelNama}. Perlu peningkatan latihan dan pendalaman pada beberapa materi esensial.",
            default => "Perlu bimbingan dan pendampingan belajar lebih intensif dalam memahami kompetensi dasar pada mata pelajaran {$mapelNama}.",
        };
    }

    public function getFase(?string $tingkat): string
    {
        $normalized = strtoupper(trim((string) $tingkat));

        return in_array($normalized, ['X', '10'], true) ? 'E' : 'F';
    }

    public function getSemesterLabel(?Semester $semester): string
    {
        if (! $semester) {
            return '-';
        }

        $nama = strtolower(trim((string) $semester->nama));

        return match ($nama) {
            'ganjil' => '1 (Ganjil)',
            'genap' => '2 (Genap)',
            default => ucfirst((string) $semester->nama),
        };
    }

    public function getKepalaSekolah(): ?Guru
    {
        return Guru::whereHas('user.role', fn ($q) => $q->where('name', 'kepala_sekolah'))
            ->where('status', 'aktif')
            ->first() ?? Guru::where('status', 'aktif')->first();
    }

    /**
     * Memeriksa kelengkapan seluruh nilai siswa aktif pada suatu semester sebelum rapor dibuka.
     */
    public function checkKelengkapanNilaiSemester(Semester $semester): array
    {
        $kelasAkademiks = KelasAkademik::with([
            'kelas.jurusan',
            'anggotaKelas' => function ($query) {
                $query->whereHas('siswa', fn ($sq) => $sq->where('status', 'aktif'));
            },
            'mengajars' => function ($query) use ($semester) {
                $query->where('semester_id', $semester->id)
                    ->with([
                        'mataPelajaran:id,nama,kode',
                        'guru:id,nama',
                        'penilaians:id,mengajar_id,jenis_nilai_id,judul',
                        'penilaians.nilais:id,penilaian_id,siswa_id,nilai',
                    ]);
            },
        ])
            ->where('tahun_akademik_id', $semester->tahun_akademik_id)
            ->get()
            ->sortBy(fn (KelasAkademik $ka) => $ka->nama_lengkap)
            ->values();

        $kelasDenganSiswaAktif = $kelasAkademiks->filter(
            fn (KelasAkademik $ka) => $ka->anggotaKelas->isNotEmpty()
        );

        if ($kelasDenganSiswaAktif->isEmpty()) {
            return [
                'is_complete' => false,
                'total_mengajar' => 0,
                'complete_mengajar' => 0,
                'missing_count' => 1,
                'issues' => [
                    'Belum terdapat kelas akademik dengan siswa aktif pada periode tahun akademik ini.',
                ],
            ];
        }

        $totalMengajar = 0;
        $completeMengajar = 0;
        $issues = [];

        foreach ($kelasDenganSiswaAktif as $kelasAkademik) {
            $activeSiswaIds = $kelasAkademik->anggotaKelas
                ->pluck('siswa_id')
                ->unique()
                ->values();
            $totalSiswaAktif = $activeSiswaIds->count();
            $namaKelas = $kelasAkademik->nama_lengkap;

            if ($kelasAkademik->mengajars->isEmpty()) {
                $issues[] = "Kelas {$namaKelas}: belum memiliki penugasan mata pelajaran pada semester ini.";
                continue;
            }

            foreach ($kelasAkademik->mengajars as $mengajar) {
                $totalMengajar++;
                $mapelNama = $mengajar->mataPelajaran?->nama ?? 'Mata Pelajaran';
                $guruNama = $mengajar->guru?->nama ?? 'Guru belum ditentukan';

                if ($mengajar->penilaians->isEmpty()) {
                    $issues[] = "Kelas {$namaKelas} — {$mapelNama} ({$guruNama}): belum ada agenda penilaian/nilai yang diinput.";
                    continue;
                }

                $incompletePenilaians = [];

                foreach ($mengajar->penilaians as $penilaian) {
                    $gradedActiveCount = $penilaian->nilais
                        ->whereNotNull('nilai')
                        ->pluck('siswa_id')
                        ->intersect($activeSiswaIds)
                        ->unique()
                        ->count();

                    if ($gradedActiveCount < $totalSiswaAktif) {
                        $judul = $penilaian->judul ?: 'Penilaian';
                        $incompletePenilaians[] = "{$judul} ({$gradedActiveCount}/{$totalSiswaAktif} siswa)";
                    }
                }

                if (! empty($incompletePenilaians)) {
                    $preview = implode(', ', array_slice($incompletePenilaians, 0, 3));
                    if (count($incompletePenilaians) > 3) {
                        $preview .= ', dst.';
                    }

                    $issues[] = "Kelas {$namaKelas} — {$mapelNama} ({$guruNama}): nilai belum lengkap pada {$preview}.";
                } else {
                    $completeMengajar++;
                }
            }
        }

        if ($totalMengajar === 0 && empty($issues)) {
            $issues[] = 'Belum ada penugasan mengajar pada semester ini.';
        }

        return [
            'is_complete' => empty($issues) && $totalMengajar > 0,
            'total_mengajar' => $totalMengajar,
            'complete_mengajar' => $completeMengajar,
            'missing_count' => count($issues),
            'issues' => $issues,
        ];
    }
}
