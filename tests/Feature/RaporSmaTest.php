<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\JenisNilai;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\KelasAkademik;
use App\Models\MataPelajaran;
use App\Models\Mengajar;
use App\Models\Nilai;
use App\Models\Penilaian;
use App\Models\Pertemuan;
use App\Models\Role;
use App\Models\Sekolah;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RaporSmaTest extends TestCase
{
    use RefreshDatabase;

    private User $tuUser;
    private User $kepsekUser;
    private User $waliUser;
    private User $siswaUser;
    private Siswa $siswa;
    private KelasAkademik $kelasAkademik;
    private Semester $semester;

    protected function setUp(): void
    {
        parent::setUp();

        $roleTu = Role::create(['name' => 'pegawai_tu']);
        $roleKepsek = Role::create(['name' => 'kepala_sekolah']);
        $roleGuru = Role::create(['name' => 'guru']);
        $roleSiswa = Role::create(['name' => 'siswa']);

        Sekolah::create([
            'nama_instansi' => 'PEMERINTAH PROVINSI NTT',
            'nama_dinas' => 'DINAS PENDIDIKAN DAN KEBUDAYAAN',
            'nama_sekolah' => 'SMA NEGERI 1 KUPANG TIMUR',
            'alamat' => 'Jl. Timor Raya Km. 25',
            'kepala_sekolah_nama' => 'Drs. Yakob Manafe, M.Pd',
            'kepala_sekolah_nip' => '197501012000011001',
            'kepala_sekolah_ttd_lokasi' => 'Kupang Timur',
        ]);

        $this->tuUser = User::create([
            'role_id' => $roleTu->id,
            'name' => 'Staf TU',
            'email' => 'tu@sman.test',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $this->kepsekUser = User::create([
            'role_id' => $roleKepsek->id,
            'name' => 'Drs. Yakob Manafe, M.Pd',
            'email' => 'kepsek@sman.test',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $this->waliUser = User::create([
            'role_id' => $roleGuru->id,
            'name' => 'Budi Santoso, S.Pd',
            'email' => 'wali@sman.test',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $waliGuru = Guru::create([
            'user_id' => $this->waliUser->id,
            'nip' => '198501012010011001',
            'nama' => 'Budi Santoso, S.Pd',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        $this->siswaUser = User::create([
            'role_id' => $roleSiswa->id,
            'name' => 'Maria Fernandez',
            'email' => 'maria@sman.test',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $this->siswa = Siswa::create([
            'user_id' => $this->siswaUser->id,
            'nis' => '2026001',
            'nisn' => '0081234567',
            'nama' => 'Maria Fernandez',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
        ]);

        $tahunAkademik = TahunAkademik::create([
            'nama' => '2026/2027',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
            'is_active' => true,
        ]);

        $this->semester = Semester::create([
            'tahun_akademik_id' => $tahunAkademik->id,
            'nama' => 'genap',
            'tanggal_mulai' => '2027-01-02',
            'tanggal_selesai' => '2027-06-20',
            'tanggal_rapor' => '2027-06-19',
            'is_active' => true,
            'is_rapor_open' => false,
        ]);

        $jurusan = Jurusan::create([
            'kode' => 'MIPA',
            'nama' => 'Matematika dan Ilmu Pengetahuan Alam',
            'is_active' => true,
        ]);

        $kelas = Kelas::create([
            'jurusan_id' => $jurusan->id,
            'tingkat' => 'XI',
            'nama' => '1',
            'is_active' => true,
        ]);

        $this->kelasAkademik = KelasAkademik::create([
            'kelas_id' => $kelas->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'wali_kelas_id' => $waliGuru->id,
        ]);

        AnggotaKelas::create([
            'kelas_akademik_id' => $this->kelasAkademik->id,
            'siswa_id' => $this->siswa->id,
        ]);

        $mapelUmum = MataPelajaran::create([
            'kode' => 'MTK',
            'nama' => 'Matematika (Wajib)',
            'kelompok' => 'wajib',
            'urutan' => 4,
            'is_active' => true,
        ]);

        $mapelPeminatan = MataPelajaran::create([
            'kode' => 'FIS',
            'nama' => 'Fisika',
            'kelompok' => 'peminatan',
            'urutan' => 12,
            'is_active' => true,
        ]);

        $mengajarMtk = Mengajar::create([
            'guru_id' => $waliGuru->id,
            'mata_pelajaran_id' => $mapelUmum->id,
            'kelas_akademik_id' => $this->kelasAkademik->id,
            'semester_id' => $this->semester->id,
        ]);

        $mengajarFis = Mengajar::create([
            'guru_id' => $waliGuru->id,
            'mata_pelajaran_id' => $mapelPeminatan->id,
            'kelas_akademik_id' => $this->kelasAkademik->id,
            'semester_id' => $this->semester->id,
        ]);

        $jenisNh = JenisNilai::create([
            'kode' => 'NH',
            'nama' => 'Nilai Harian',
            'bobot' => 50,
            'urutan' => 1,
            'is_active' => true,
        ]);

        $jenisUas = JenisNilai::create([
            'kode' => 'UAS',
            'nama' => 'Ujian Akhir Semester',
            'bobot' => 50,
            'urutan' => 2,
            'is_active' => true,
        ]);

        foreach ([[$mengajarMtk, 88, 92], [$mengajarFis, 80, 85]] as [$mengajar, $nh, $uas]) {
            $p1 = Penilaian::create([
                'mengajar_id' => $mengajar->id,
                'jenis_nilai_id' => $jenisNh->id,
                'judul' => 'UH 1',
                'tanggal' => '2027-03-10',
            ]);
            Nilai::create(['penilaian_id' => $p1->id, 'siswa_id' => $this->siswa->id, 'nilai' => $nh]);

            $p2 = Penilaian::create([
                'mengajar_id' => $mengajar->id,
                'jenis_nilai_id' => $jenisUas->id,
                'judul' => 'PAS',
                'tanggal' => '2027-06-05',
            ]);
            Nilai::create(['penilaian_id' => $p2->id, 'siswa_id' => $this->siswa->id, 'nilai' => $uas]);
        }

        // Siswa sakit di 1 tanggal yang sama pada 2 mata pelajaran berbeda -> harus terhitung 1 hari!
        $pertemuanMtk = Pertemuan::create([
            'mengajar_id' => $mengajarMtk->id,
            'pertemuan_ke' => 1,
            'tanggal' => '2027-02-15',
            'materi' => 'Trigonometri',
        ]);
        $pertemuanFis = Pertemuan::create([
            'mengajar_id' => $mengajarFis->id,
            'pertemuan_ke' => 1,
            'tanggal' => '2027-02-15',
            'materi' => 'Termodinamika',
        ]);

        Absensi::create(['pertemuan_id' => $pertemuanMtk->id, 'siswa_id' => $this->siswa->id, 'status' => 'sakit']);
        Absensi::create(['pertemuan_id' => $pertemuanFis->id, 'siswa_id' => $this->siswa->id, 'status' => 'sakit']);
    }

    public function test_wali_kelas_can_manage_ekskul_catatan_and_print_sma_rapor(): void
    {
        // Sebelum override, 2 absensi sakit pada tanggal yang sama terhitung 1 hari
        $this->actingAs($this->waliUser)
            ->get(route('wali-kelas.rapor.cetak', ['siswa' => $this->siswa->id, 'semester_id' => $this->semester->id]))
            ->assertOk()
            ->assertSee('print-running-footer', false)
            ->assertSee('print-footer-spacer', false)
            ->assertSee('PEMERINTAH PROVINSI NTT')
            ->assertSee('DINAS PENDIDIKAN DAN KEBUDAYAAN')
            ->assertSee('LAPORAN HASIL BELAJAR (RAPOR)')
            ->assertSee('A. Kelompok Mata Pelajaran Umum')
            ->assertSee('B. Kelompok Mata Pelajaran Pilihan / Peminatan')
            ->assertSee('Fase')
            ->assertSee('2 (Genap)')
            ->assertSee('1 hari');

        // Wali Kelas menyimpan Ekstrakurikuler, Override Absensi, Catatan, dan Kenaikan Kelas
        $this->actingAs($this->waliUser)
            ->put(route('wali-kelas.rapor.catatan', $this->siswa), [
                'semester_id' => $this->semester->id,
                'catatan' => 'Pertahankan prestasi akademik dan semangat kepemimpinan di kelas.',
                'status_kenaikan' => 'Naik ke Kelas XII (Dua Belas)',
                'sakit_override' => 2,
                'izin_override' => 1,
                'alpa_override' => 0,
                'ekskul' => [
                    [
                        'nama_ekskul' => 'Pramuka',
                        'predikat' => 'Sangat Baik',
                        'keterangan' => 'Aktif dalam kegiatan kepramukaan dan kemah bakti.',
                    ],
                    [
                        'nama_ekskul' => 'OSIS',
                        'predikat' => 'Baik',
                        'keterangan' => 'Berperan aktif sebagai pengurus bidang akademik.',
                    ],
                ],
            ])
            ->assertRedirect();

        // Verifikasi hasil cetak rapor menampilkan data lengkap SMA
        $this->actingAs($this->waliUser)
            ->get(route('wali-kelas.rapor.cetak', ['siswa' => $this->siswa->id, 'semester_id' => $this->semester->id]))
            ->assertOk()
            ->assertSee('Pramuka')
            ->assertSee('Sangat Baik')
            ->assertSee('OSIS')
            ->assertSee('2 hari')
            ->assertSee('1 hari')
            ->assertSee('Pertahankan prestasi akademik dan semangat kepemimpinan di kelas.')
            ->assertSee('Naik ke Kelas XII (Dua Belas)')
            ->assertSee('Budi Santoso, S.Pd')
            ->assertSee('Drs. Yakob Manafe, M.Pd');

        // Verifikasi cetak massal 1 kelas oleh Wali Kelas
        $this->actingAs($this->waliUser)
            ->get(route('wali-kelas.rapor.cetak-kelas', ['semester_id' => $this->semester->id]))
            ->assertOk()
            ->assertSee('Cetak Massal Rapor Siswa')
            ->assertSee('MARIA FERNANDEZ');
    }

    public function test_pegawai_tu_and_kepsek_can_access_rapor_menu_toggle_publication_and_print(): void
    {
        // Siswa belum bisa cetak sebelum dibuka TU
        $this->actingAs($this->siswaUser)
            ->get(route('siswa.rapor.cetak', ['semester_id' => $this->semester->id]))
            ->assertForbidden();

        // TU membuka halaman Laporan -> Rapor Siswa
        $this->actingAs($this->tuUser)
            ->get(route('pegawai-tu.laporan.rapor.index'))
            ->assertOk()
            ->assertSee('Rapor Siswa (SMA)')
            ->assertSee('Maria Fernandez');

        // TU mencetak rapor per siswa & massal 1 kelas
        $this->actingAs($this->tuUser)
            ->get(route('pegawai-tu.laporan.rapor.cetak-siswa', [
                'siswa' => $this->siswa->id,
                'semester_id' => $this->semester->id,
                'kelas_akademik_id' => $this->kelasAkademik->id,
            ]))
            ->assertOk()
            ->assertSee('LAPORAN HASIL BELAJAR (RAPOR)');

        $this->actingAs($this->tuUser)
            ->get(route('pegawai-tu.laporan.rapor.cetak-kelas', [
                'semester_id' => $this->semester->id,
                'kelas_akademik_id' => $this->kelasAkademik->id,
            ]))
            ->assertOk()
            ->assertSee('MARIA FERNANDEZ');

        // TU membuka akses publikasi rapor ke akun siswa
        $this->actingAs($this->tuUser)
            ->put(route('pegawai-tu.laporan.rapor.publikasi', $this->semester), [
                'is_rapor_open' => 1,
                'tanggal_rapor' => '2027-06-20',
            ])
            ->assertRedirect();

        $this->assertTrue($this->semester->fresh()->is_rapor_open);

        // Sekarang Siswa dapat melihat & mencetak lembar rapor SMA resmi
        $this->actingAs($this->siswaUser)
            ->get(route('siswa.rapor.index', ['semester_id' => $this->semester->id]))
            ->assertOk()
            ->assertSee('A. Kelompok Mata Pelajaran Umum')
            ->assertSee('B. Kelompok Mata Pelajaran Pilihan / Peminatan');

        $this->actingAs($this->siswaUser)
            ->get(route('siswa.rapor.cetak', ['semester_id' => $this->semester->id]))
            ->assertOk()
            ->assertSee('LAPORAN HASIL BELAJAR (RAPOR)');

        // Kepala Sekolah dapat mengakses monitoring & cetak rapor
        $this->actingAs($this->kepsekUser)
            ->get(route('kepala-sekolah.laporan.rapor.index'))
            ->assertOk()
            ->assertSee('Maria Fernandez');

        $this->actingAs($this->kepsekUser)
            ->get(route('kepala-sekolah.laporan.rapor.cetak-kelas', [
                'semester_id' => $this->semester->id,
                'kelas_akademik_id' => $this->kelasAkademik->id,
            ]))
            ->assertOk()
            ->assertSee('MARIA FERNANDEZ');
    }

    public function test_cannot_open_rapor_when_grades_are_incomplete_across_all_endpoints(): void
    {
        // Tambahkan siswa aktif kedua yang belum memiliki nilai sama sekali di kelas tersebut
        $siswa2User = User::create([
            'role_id' => Role::where('name', 'siswa')->firstOrFail()->id,
            'name' => 'Yohanes Bria',
            'email' => 'yohanes@sman.test',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $siswa2 = Siswa::create([
            'user_id' => $siswa2User->id,
            'nis' => '2026002',
            'nisn' => '0081234568',
            'nama' => 'Yohanes Bria',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        AnggotaKelas::create([
            'kelas_akademik_id' => $this->kelasAkademik->id,
            'siswa_id' => $siswa2->id,
        ]);

        // Halaman Laporan -> Rapor Siswa menampilkan modal konfirmasi & peringatan nilai belum lengkap
        $this->actingAs($this->tuUser)
            ->get(route('pegawai-tu.laporan.rapor.index'))
            ->assertOk()
            ->assertSee('modalKonfirmasiPublikasi', false)
            ->assertSee('Akses Rapor Belum Dapat Dibuka!');

        // 1. Endpoint Laporan Rapor menolak pembukaan rapor jika nilai belum lengkap
        $this->actingAs($this->tuUser)
            ->put(route('pegawai-tu.laporan.rapor.publikasi', $this->semester), [
                'is_rapor_open' => 1,
                'tanggal_rapor' => '2027-06-20',
            ])
            ->assertRedirect()
            ->assertSessionHas('error')
            ->assertSessionHas('incomplete_issues');

        $this->assertFalse($this->semester->fresh()->is_rapor_open);

        // 2. Endpoint Master Semester toggle-rapor juga menolak pembukaan rapor
        $this->actingAs($this->tuUser)
            ->put(route('pegawai-tu.master.semester.toggle-rapor', $this->semester))
            ->assertRedirect()
            ->assertSessionHas('error')
            ->assertSessionHas('incomplete_issues');

        $this->assertFalse($this->semester->fresh()->is_rapor_open);

        // 3. Endpoint Master Semester update dengan is_rapor_open = 1 juga menolak dengan error validasi
        $this->actingAs($this->tuUser)
            ->put(route('pegawai-tu.master.semester.update', $this->semester), [
                'tahun_akademik_id' => $this->semester->tahun_akademik_id,
                'nama' => $this->semester->nama,
                'tanggal_mulai' => $this->semester->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $this->semester->tanggal_selesai->format('Y-m-d'),
                'tanggal_rapor' => '2027-06-20',
                'is_active' => 1,
                'is_rapor_open' => 1,
            ])
            ->assertSessionHasErrors(['is_rapor_open']);

        $this->assertFalse($this->semester->fresh()->is_rapor_open);

        // Lengkapi seluruh nilai untuk siswa kedua pada semua penilaian semester ini
        foreach (Penilaian::all() as $penilaian) {
            Nilai::create([
                'penilaian_id' => $penilaian->id,
                'siswa_id' => $siswa2->id,
                'nilai' => 85,
            ]);
        }

        // Setelah seluruh nilai lengkap, pembukaan rapor berhasil
        $this->actingAs($this->tuUser)
            ->put(route('pegawai-tu.laporan.rapor.publikasi', $this->semester), [
                'is_rapor_open' => 1,
                'tanggal_rapor' => '2027-06-20',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($this->semester->fresh()->is_rapor_open);
    }
}
