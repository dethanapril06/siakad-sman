<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\Pertemuan;
use App\Models\Sekolah;
use App\Models\Semester;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LaporanKeterlambatanController extends Controller
{
    public function index(Request $request): View
    {
        $guru = Auth::user()->guru;
        abort_if(! $guru, 403, 'Data guru tidak ditemukan.');

        $kelasWali = $guru->kelasWaliAktif();
        abort_if(! $kelasWali, 403, 'Anda tidak memiliki kelas wali aktif.');

        $kelasWali->load(['kelas.jurusan', 'tahunAkademik']);

        $semesterId = $request->integer('semester_id');
        if (! $semesterId) {
            $semesterId = Semester::aktif()
                ->where('tahun_akademik_id', $kelasWali->tahun_akademik_id)
                ->value('id');
        }

        $mataPelajaranId = $request->integer('mata_pelajaran_id');
        $siswaId = $request->integer('siswa_id');
        $tanggalMulai = $request->date('tanggal_mulai');
        $tanggalSelesai = $request->date('tanggal_selesai');

        $semesters = Semester::with('tahunAkademik')
            ->where('tahun_akademik_id', $kelasWali->tahun_akademik_id)
            ->orderBy('tanggal_mulai')
            ->get();

        $selectedSemester = $semesterId ? $semesters->firstWhere('id', $semesterId) : null;

        $mataPelajarans = MataPelajaran::whereHas('mengajars', function ($query) use ($kelasWali, $semesterId) {
            $query->where('kelas_akademik_id', $kelasWali->id);
            if ($semesterId) {
                $query->where('semester_id', $semesterId);
            }
        })->orderBy('nama')->get();

        $siswas = Siswa::whereHas('anggotaKelas', function ($query) use ($kelasWali) {
            $query->where('kelas_akademik_id', $kelasWali->id);
        })->orderBy('nama')->get();

        $keterlambatans = $this->getKeterlambatanData(
            $kelasWali,
            $semesterId,
            $mataPelajaranId,
            $siswaId,
            $tanggalMulai,
            $tanggalSelesai
        );

        return view('wali-kelas.laporan-keterlambatan.index', compact(
            'kelasWali',
            'semesters',
            'selectedSemester',
            'mataPelajarans',
            'siswas',
            'semesterId',
            'mataPelajaranId',
            'siswaId',
            'tanggalMulai',
            'tanggalSelesai',
            'keterlambatans'
        ));
    }

    public function cetak(Request $request): View
    {
        $guru = Auth::user()->guru;
        abort_if(! $guru, 403, 'Data guru tidak ditemukan.');

        $kelasWali = $guru->kelasWaliAktif();
        abort_if(! $kelasWali, 403, 'Anda tidak memiliki kelas wali aktif.');

        $kelasWali->load(['kelas.jurusan', 'tahunAkademik']);

        $semesterId = $request->integer('semester_id');
        if (! $semesterId) {
            $semesterId = Semester::aktif()
                ->where('tahun_akademik_id', $kelasWali->tahun_akademik_id)
                ->value('id');
        }

        $mataPelajaranId = $request->integer('mata_pelajaran_id');
        $siswaId = $request->integer('siswa_id');
        $tanggalMulai = $request->date('tanggal_mulai');
        $tanggalSelesai = $request->date('tanggal_selesai');

        $selectedSemester = $semesterId ? Semester::with('tahunAkademik')->find($semesterId) : null;
        $selectedMataPelajaran = $mataPelajaranId ? MataPelajaran::find($mataPelajaranId) : null;
        $selectedSiswa = $siswaId ? Siswa::find($siswaId) : null;

        $keterlambatans = $this->getKeterlambatanData(
            $kelasWali,
            $semesterId,
            $mataPelajaranId,
            $siswaId,
            $tanggalMulai,
            $tanggalSelesai
        );

        $rekapPerSiswa = $keterlambatans->groupBy('siswa_id')->map(function ($items) {
            return [
                'siswa' => $items->first()->siswa,
                'jumlah' => $items->count(),
            ];
        })->sortByDesc('jumlah');

        $sekolahSetting = Sekolah::getSetting();
        $kepalaSekolah = Guru::whereHas('user.role', fn ($q) => $q->where('name', 'kepala_sekolah'))
            ->where('status', 'aktif')
            ->first() ?? Guru::where('status', 'aktif')->first();

        return view('wali-kelas.laporan-keterlambatan.cetak', compact(
            'kelasWali',
            'guru',
            'selectedSemester',
            'selectedMataPelajaran',
            'selectedSiswa',
            'tanggalMulai',
            'tanggalSelesai',
            'keterlambatans',
            'rekapPerSiswa',
            'sekolahSetting',
            'kepalaSekolah'
        ));
    }

    private function getKeterlambatanData(
        $kelasWali,
        ?int $semesterId,
        ?int $mataPelajaranId,
        ?int $siswaId,
        $tanggalMulai,
        $tanggalSelesai
    ) {
        $siswaIds = AnggotaKelas::where('kelas_akademik_id', $kelasWali->id)
            ->pluck('siswa_id');

        return Absensi::with([
            'siswa',
            'pertemuan.mengajar.guru',
            'pertemuan.mengajar.mataPelajaran',
            'pertemuan.mengajar.semester.tahunAkademik',
        ])
            ->where('absensis.status', 'terlambat')
            ->whereIn('absensis.siswa_id', $siswaIds)
            ->whereHas('pertemuan.mengajar', function ($query) use ($kelasWali, $semesterId, $mataPelajaranId) {
                $query->where('kelas_akademik_id', $kelasWali->id);
                if ($semesterId) {
                    $query->where('semester_id', $semesterId);
                }
                if ($mataPelajaranId) {
                    $query->where('mata_pelajaran_id', $mataPelajaranId);
                }
            })
            ->when($siswaId, fn ($query) => $query->where('absensis.siswa_id', $siswaId))
            ->when($tanggalMulai, fn ($query) => $query->whereHas('pertemuan', fn ($sq) => $sq->whereDate('tanggal', '>=', $tanggalMulai)))
            ->when($tanggalSelesai, fn ($query) => $query->whereHas('pertemuan', fn ($sq) => $sq->whereDate('tanggal', '<=', $tanggalSelesai)))
            ->orderByDesc(
                Pertemuan::select('tanggal')
                    ->whereColumn('pertemuans.id', 'absensis.pertemuan_id')
            )
            ->get();
    }
}
