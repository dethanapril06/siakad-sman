<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\CatatanWaliKelas;
use App\Models\EkstrakurikulerRapor;
use App\Models\Semester;
use App\Models\Siswa;
use App\Services\RaporService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RaporController extends Controller
{
    public function __construct(
        protected RaporService $raporService
    ) {}

    public function index(Request $request): View
    {
        $guru = Auth::user()->guru;

        abort_if(! $guru, 403, 'Data guru tidak ditemukan.');

        $kelasWali = $guru->kelasWaliAktif();

        abort_if(! $kelasWali, 403, 'Anda tidak memiliki kelas wali aktif.');

        $semesterId = $request->integer('semester_id');

        if (! $semesterId) {
            $semesterId = Semester::aktif()
                ->where('tahun_akademik_id', $kelasWali->tahun_akademik_id)
                ->value('id');
        }

        $semesterAktif = $semesterId
            ? Semester::with('tahunAkademik')->find($semesterId)
            : Semester::aktif()->with('tahunAkademik')->first();

        $semesters = Semester::with('tahunAkademik')
            ->where('tahun_akademik_id', $kelasWali->tahun_akademik_id)
            ->orderBy('tanggal_mulai')
            ->get();

        $anggotaKelas = AnggotaKelas::with([
            'siswa.catatanWaliKelas' => function ($q) use ($semesterId, $kelasWali) {
                $q->where('semester_id', $semesterId)->where('kelas_akademik_id', $kelasWali->id);
            },
            'siswa.ekstrakurikulerRapors' => function ($q) use ($semesterId, $kelasWali) {
                $q->where('semester_id', $semesterId)->where('kelas_akademik_id', $kelasWali->id)->orderBy('id');
            },
        ])
            ->where('kelas_akademik_id', $kelasWali->id)
            ->get()
            ->filter(fn (AnggotaKelas $a) => $a->siswa !== null)
            ->sortBy(fn (AnggotaKelas $a) => $a->siswa->nama)
            ->values();

        $ledger = $semesterId ? $this->raporService->getLedgerKelas($kelasWali->id, $semesterId) : [];

        $siswaStats = [];
        foreach ($ledger as $rank => $item) {
            $siswaStats[$item['siswa']->id] = [
                'rank' => $rank + 1,
                'rata_rata' => $item['rata_rata'],
                'total_nilai' => $item['total_nilai'],
                'presensi' => $item['presensi'],
            ];
        }

        return view(
            'wali-kelas.rapor.index',
            compact(
                'kelasWali',
                'semesterAktif',
                'semesters',
                'anggotaKelas',
                'siswaStats'
            )
        );
    }

    public function updateCatatan(Request $request, Siswa $siswa): RedirectResponse
    {
        $guru = Auth::user()->guru;
        $kelasWali = $guru?->kelasWaliAktif();

        abort_unless($kelasWali, 403, 'Akses ditolak.');

        $isMember = AnggotaKelas::where('kelas_akademik_id', $kelasWali->id)
            ->where('siswa_id', $siswa->id)
            ->exists();

        abort_unless($isMember, 403, 'Siswa bukan anggota kelas wali Anda.');

        $validated = $request->validate([
            'semester_id' => ['required', 'exists:semesters,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'status_kenaikan' => ['nullable', 'string', 'max:120'],
            'sakit_override' => ['nullable', 'integer', 'min:0', 'max:366'],
            'izin_override' => ['nullable', 'integer', 'min:0', 'max:366'],
            'alpa_override' => ['nullable', 'integer', 'min:0', 'max:366'],
            'ekskul' => ['nullable', 'array', 'max:10'],
            'ekskul.*.nama_ekskul' => ['nullable', 'string', 'max:120'],
            'ekskul.*.predikat' => ['nullable', Rule::in(['Sangat Baik', 'Baik', 'Cukup', 'Kurang'])],
            'ekskul.*.keterangan' => ['nullable', 'string', 'max:300'],
        ]);

        DB::transaction(function () use ($siswa, $kelasWali, $validated): void {
            CatatanWaliKelas::updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'semester_id' => $validated['semester_id'],
                    'kelas_akademik_id' => $kelasWali->id,
                ],
                [
                    'catatan' => $validated['catatan'] ?? null,
                    'status_kenaikan' => $validated['status_kenaikan'] ?? null,
                    'sakit_override' => $validated['sakit_override'] ?? null,
                    'izin_override' => $validated['izin_override'] ?? null,
                    'alpa_override' => $validated['alpa_override'] ?? null,
                ]
            );

            EkstrakurikulerRapor::where('siswa_id', $siswa->id)
                ->where('semester_id', $validated['semester_id'])
                ->where('kelas_akademik_id', $kelasWali->id)
                ->delete();

            foreach ($validated['ekskul'] ?? [] as $item) {
                $namaEkskul = trim((string) ($item['nama_ekskul'] ?? ''));
                if ($namaEkskul === '') {
                    continue;
                }

                EkstrakurikulerRapor::create([
                    'siswa_id' => $siswa->id,
                    'semester_id' => $validated['semester_id'],
                    'kelas_akademik_id' => $kelasWali->id,
                    'nama_ekskul' => $namaEkskul,
                    'predikat' => $item['predikat'] ?: 'Baik',
                    'keterangan' => trim((string) ($item['keterangan'] ?? '')) ?: null,
                ]);
            }
        });

        return back()->with('success', "Data pelengkap rapor siswa {$siswa->nama} berhasil disimpan.");
    }

    public function cetakSiswa(Request $request, Siswa $siswa): View
    {
        $guru = Auth::user()->guru;
        $kelasWali = $guru?->kelasWaliAktif();

        abort_unless($kelasWali, 403, 'Akses ditolak.');

        $isMember = AnggotaKelas::where('kelas_akademik_id', $kelasWali->id)
            ->where('siswa_id', $siswa->id)
            ->exists();

        abort_unless($isMember, 403, 'Siswa bukan anggota kelas wali Anda.');

        $semesterId = $request->integer('semester_id');
        $raporData = $this->raporService->getRaporSiswa($siswa, $semesterId ?: null, $kelasWali->id);

        abort_if(empty($raporData), 404, 'Data rapor siswa belum tersedia.');

        return view('wali-kelas.rapor.cetak', $raporData);
    }

    public function cetakKelas(Request $request): View
    {
        $guru = Auth::user()->guru;
        $kelasWali = $guru?->kelasWaliAktif();

        abort_unless($kelasWali, 403, 'Akses ditolak.');

        $semesterId = $request->integer('semester_id');
        $semester = $semesterId
            ? Semester::with('tahunAkademik')->findOrFail($semesterId)
            : Semester::aktif()->with('tahunAkademik')->firstOrFail();

        $raporList = $this->raporService->getRaporKelas($kelasWali->id, $semester->id);

        return view('rapor.cetak-kelas', [
            'kelasAkademik' => $kelasWali,
            'semester' => $semester,
            'raporList' => $raporList,
        ]);
    }
}
