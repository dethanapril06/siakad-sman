<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Models\KelasAkademik;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\TahunAkademik;
use App\Services\RaporService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RaporController extends Controller
{
    public function __construct(
        protected RaporService $raporService
    ) {}

    public function index(Request $request): View
    {
        $tahunAkademiks = TahunAkademik::orderByDesc('nama')->get();

        $tahunAkademikId = $request->integer('tahun_akademik_id');
        if (! $tahunAkademikId) {
            $tahunAkademikId = TahunAkademik::aktif()->value('id')
                ?? $tahunAkademiks->first()?->id;
        }

        $semesters = Semester::with('tahunAkademik')
            ->when($tahunAkademikId, fn ($q) => $q->where('tahun_akademik_id', $tahunAkademikId))
            ->orderBy('tanggal_mulai')
            ->get();

        $semesterId = $request->integer('semester_id');
        $selectedSemester = $semesterId
            ? $semesters->firstWhere('id', $semesterId) ?? Semester::with('tahunAkademik')->find($semesterId)
            : ($semesters->firstWhere('is_active', true) ?? $semesters->first());

        if ($selectedSemester && (int) $selectedSemester->tahun_akademik_id !== (int) $tahunAkademikId) {
            $tahunAkademikId = $selectedSemester->tahun_akademik_id;
            $semesters = Semester::with('tahunAkademik')
                ->where('tahun_akademik_id', $tahunAkademikId)
                ->orderBy('tanggal_mulai')
                ->get();
        }

        $kelasAkademiks = KelasAkademik::with(['kelas.jurusan', 'waliKelas', 'tahunAkademik'])
            ->when($tahunAkademikId, fn ($q) => $q->where('tahun_akademik_id', $tahunAkademikId))
            ->withCount('anggotaKelas')
            ->get()
            ->sortBy(fn (KelasAkademik $ka) => $ka->nama_lengkap)
            ->values();

        $kelasAkademikId = $request->integer('kelas_akademik_id');
        $selectedKelas = $kelasAkademikId
            ? $kelasAkademiks->firstWhere('id', $kelasAkademikId)
            : $kelasAkademiks->first();

        $raporList = [];
        if ($selectedKelas && $selectedSemester) {
            $raporList = $this->raporService->getRaporKelas($selectedKelas->id, $selectedSemester->id);
        }

        $kelengkapanSemester = $selectedSemester
            ? $this->raporService->checkKelengkapanNilaiSemester($selectedSemester)
            : null;

        return view('laporan.rapor.index', [
            'tahunAkademiks' => $tahunAkademiks,
            'tahunAkademikId' => $tahunAkademikId,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'kelasAkademiks' => $kelasAkademiks,
            'selectedKelas' => $selectedKelas,
            'raporList' => $raporList,
            'kelengkapanSemester' => $kelengkapanSemester,
        ]);
    }

    public function togglePublikasi(Request $request, Semester $semester): RedirectResponse
    {
        $validated = $request->validate([
            'is_rapor_open' => ['required', 'boolean'],
            'tanggal_rapor' => ['nullable', 'date'],
        ]);

        $wantOpen = (bool) $validated['is_rapor_open'];

        if ($wantOpen) {
            $kelengkapan = $this->raporService->checkKelengkapanNilaiSemester($semester);

            if (! $kelengkapan['is_complete']) {
                return back()
                    ->with('error', 'Gagal membuka akses Rapor Semester ' . ucfirst($semester->nama) . ': semua nilai siswa aktif wajib masuk terlebih dahulu.')
                    ->with('incomplete_issues', $kelengkapan['issues']);
            }
        }

        $semester->update([
            'is_rapor_open' => $wantOpen,
            'tanggal_rapor' => $validated['tanggal_rapor'] ?? ($semester->tanggal_rapor ?? now()),
        ]);

        $statusText = $semester->is_rapor_open
            ? 'dibuka untuk siswa'
            : 'ditutup kembali';

        return back()->with('success', 'Akses publikasi Rapor Semester ' . ucfirst($semester->nama) . " berhasil {$statusText}.");
    }

    public function cetakSiswa(Request $request, Siswa $siswa): View
    {
        $semesterId = $request->integer('semester_id') ?: null;
        $kelasAkademikId = $request->integer('kelas_akademik_id') ?: null;

        $raporData = $this->raporService->getRaporSiswa($siswa, $semesterId, $kelasAkademikId);

        abort_if(empty($raporData), 404, 'Data rapor siswa pada semester/kelas tersebut tidak ditemukan.');

        return view('wali-kelas.rapor.cetak', $raporData);
    }

    public function cetakKelas(Request $request): View
    {
        $validated = $request->validate([
            'kelas_akademik_id' => ['required', 'exists:kelas_akademiks,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
        ]);

        $kelasAkademik = KelasAkademik::with(['kelas.jurusan', 'waliKelas', 'tahunAkademik'])
            ->findOrFail($validated['kelas_akademik_id']);
        $semester = Semester::with('tahunAkademik')
            ->findOrFail($validated['semester_id']);

        $raporList = $this->raporService->getRaporKelas($kelasAkademik->id, $semester->id);

        return view('rapor.cetak-kelas', [
            'kelasAkademik' => $kelasAkademik,
            'semester' => $semester,
            'raporList' => $raporList,
        ]);
    }
}
