@php
    $isPegawaiTu = auth()->user()->isPegawaiTu();
    $layout = $isPegawaiTu ? 'layouts.pegawai-tu' : 'layouts.kepala-sekolah';
    $routePrefix = $isPegawaiTu ? 'pegawai-tu.laporan.rapor' : 'kepala-sekolah.laporan.rapor';
@endphp

@extends($layout)

@section('title', 'Rapor Siswa')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><span class="text-muted fw-light">Laporan /</span> Rapor Siswa (SMA)</h4>
            <span class="text-muted">Monitoring kelengkapan dan pencetakan Lembar Laporan Hasil Belajar Siswa</span>
        </div>

        @if ($selectedKelas && $selectedSemester && count($raporList) > 0)
            <a
                href="{{ route($routePrefix . '.cetak-kelas', ['kelas_akademik_id' => $selectedKelas->id, 'semester_id' => $selectedSemester->id]) }}"
                target="_blank"
                class="btn btn-primary"
            >
                <i class="bx bx-printer me-1"></i> Cetak Rapor Satu Kelas ({{ count($raporList) }} Siswa)
            </a>
        @endif
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible" role="alert">
            <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible" role="alert">
            <div class="fw-bold mb-1"><i class="bx bx-error-circle me-1"></i> {{ session('error') }}</div>
            @if (session('incomplete_issues'))
                <ul class="mb-0 ps-3 small mt-2">
                    @foreach (array_slice(session('incomplete_issues'), 0, 10) as $issue)
                        <li>{{ $issue }}</li>
                    @endforeach
                    @if (count(session('incomplete_issues')) > 10)
                        <li><em>...dan {{ count(session('incomplete_issues')) - 10 }} penugasan lainnya belum lengkap.</em></li>
                    @endif
                </ul>
            @endif
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Filter Tahun Akademik, Semester & Kelas --}}
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Filter Kelas & Periode Rapor</h5>
            @if ($selectedKelas)
                <span class="badge bg-label-primary">
                    Wali Kelas: {{ $selectedKelas->waliKelas?->nama ?? 'Belum ditentukan' }}
                </span>
            @endif
        </div>
        <div class="card-body">
            <form action="{{ route($routePrefix . '.index') }}" method="GET">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label" for="tahun_akademik_id">Tahun Akademik</label>
                        <select name="tahun_akademik_id" id="tahun_akademik_id" class="form-select" onchange="this.form.submit()">
                            @foreach ($tahunAkademiks as $ta)
                                <option value="{{ $ta->id }}" @selected((string) $tahunAkademikId === (string) $ta->id)>
                                    {{ $ta->nama }} {{ $ta->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="semester_id">Semester</label>
                        <select name="semester_id" id="semester_id" class="form-select" onchange="this.form.submit()">
                            @forelse ($semesters as $sem)
                                <option value="{{ $sem->id }}" @selected((string) $selectedSemester?->id === (string) $sem->id)>
                                    {{ ucfirst($sem->nama) }} {{ $sem->is_active ? '(Aktif)' : '' }}
                                </option>
                            @empty
                                <option value="">Belum ada semester</option>
                            @endforelse
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="kelas_akademik_id">Kelas / Rombel</label>
                        <select name="kelas_akademik_id" id="kelas_akademik_id" class="form-select" onchange="this.form.submit()">
                            @forelse ($kelasAkademiks as $ka)
                                <option value="{{ $ka->id }}" @selected((string) $selectedKelas?->id === (string) $ka->id)>
                                    {{ $ka->nama_lengkap }} ({{ $ka->anggota_kelas_count }} siswa)
                                </option>
                            @empty
                                <option value="">Belum ada kelas akademik</option>
                            @endforelse
                        </select>
                    </div>

                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">
                            <i class="bx bx-filter-alt me-1"></i> Tampilkan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Kontrol Publikasi & Tanggal Rapor untuk TU / Info Status untuk Kepala Sekolah --}}
    @if ($selectedSemester)
        <div class="card mb-4 border-start border-4 {{ $selectedSemester->is_rapor_open ? 'border-success' : 'border-warning' }}">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar flex-shrink-0">
                            <span class="avatar-initial rounded {{ $selectedSemester->is_rapor_open ? 'bg-label-success' : 'bg-label-warning' }}">
                                <i class="bx {{ $selectedSemester->is_rapor_open ? 'bx-lock-open-alt' : 'bx-lock-alt' }} fs-4"></i>
                            </span>
                        </div>
                        <div>
                            <h6 class="mb-1 fw-bold text-dark d-flex flex-wrap align-items-center gap-2">
                                <span>Publikasi E-Rapor ke Akun Siswa ({{ ucfirst($selectedSemester->nama) }} {{ $selectedSemester->tahunAkademik?->nama }}):</span>
                                <span class="badge {{ $selectedSemester->is_rapor_open ? 'bg-success' : 'bg-warning' }}">
                                    {{ $selectedSemester->is_rapor_open ? 'DIBUKA' : 'DITUTUP' }}
                                </span>
                                @if ($kelengkapanSemester)
                                    <span class="badge {{ $kelengkapanSemester['is_complete'] ? 'bg-label-success' : 'bg-label-danger' }}">
                                        <i class="bx {{ $kelengkapanSemester['is_complete'] ? 'bx-check-circle' : 'bx-error-circle' }} me-1"></i>
                                        Kelengkapan Nilai Semester: {{ $kelengkapanSemester['complete_mengajar'] }}/{{ $kelengkapanSemester['total_mengajar'] }} Mapel-Kelas
                                    </span>
                                @endif
                            </h6>
                            <small class="text-muted">
                                Tanggal Pembagian Rapor di Lembar Cetak:
                                <strong>{{ $selectedSemester->tanggal_rapor ? $selectedSemester->tanggal_rapor->translatedFormat('d F Y') : 'Mengikuti tanggal hari cetak' }}</strong>
                            </small>
                        </div>
                    </div>

                    @if ($isPegawaiTu)
                        <div>
                            <button
                                type="button"
                                class="btn btn-sm {{ $selectedSemester->is_rapor_open ? 'btn-outline-warning' : 'btn-success' }}"
                                data-bs-toggle="modal"
                                data-bs-target="#modalKonfirmasiPublikasi"
                            >
                                <i class="bx {{ $selectedSemester->is_rapor_open ? 'bx-lock-alt' : 'bx-lock-open-alt' }} me-1"></i>
                                {{ $selectedSemester->is_rapor_open ? 'Tutup Akses Siswa' : 'Buka Akses Rapor Siswa' }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Modal Konfirmasi Buka / Tutup Publikasi Rapor (Khusus TU) --}}
        @if ($isPegawaiTu)
            <div class="modal fade" id="modalKonfirmasiPublikasi" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content">
                        <form action="{{ route('pegawai-tu.laporan.rapor.publikasi', $selectedSemester) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="is_rapor_open" value="{{ $selectedSemester->is_rapor_open ? '0' : '1' }}">

                            <div class="modal-header">
                                <h5 class="modal-title">
                                    @if ($selectedSemester->is_rapor_open)
                                        Konfirmasi Tutup Akses E-Rapor Siswa
                                    @else
                                        Konfirmasi Pembukaan Akses E-Rapor Siswa
                                    @endif
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>

                            <div class="modal-body">
                                @if ($selectedSemester->is_rapor_open)
                                    <div class="alert alert-warning mb-0">
                                        <h6 class="alert-heading fw-bold mb-1"><i class="bx bx-lock-alt me-1"></i> Tutup Akses Publikasi Rapor?</h6>
                                        <p class="mb-0">
                                            Apakah Anda yakin ingin menutup kembali akses lihat dan cetak E-Rapor untuk seluruh siswa pada
                                            <strong>Semester {{ ucfirst($selectedSemester->nama) }} ({{ $selectedSemester->tahunAkademik?->nama }})</strong>?
                                        </p>
                                    </div>
                                @else
                                    @if ($kelengkapanSemester && ! $kelengkapanSemester['is_complete'])
                                        <div class="alert alert-danger mb-3">
                                            <h6 class="alert-heading fw-bold mb-1">
                                                <i class="bx bx-error-circle me-1"></i> Akses Rapor Belum Dapat Dibuka!
                                            </h6>
                                            <p class="mb-0">
                                                Masih terdapat <strong>{{ $kelengkapanSemester['missing_count'] }} penugasan mata pelajaran / kelas</strong> pada semester ini yang nilainya belum masuk secara lengkap. Pastikan seluruh guru mata pelajaran sudah melengkapi nilai semua siswa aktif:
                                            </p>
                                        </div>

                                        <div class="border rounded p-3 bg-light" style="max-height: 260px; overflow-y: auto;">
                                            <ul class="mb-0 ps-3 small text-danger">
                                                @foreach ($kelengkapanSemester['issues'] as $issue)
                                                    <li class="mb-1">{{ $issue }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @else
                                        <div class="alert alert-success mb-3">
                                            <h6 class="alert-heading fw-bold mb-1">
                                                <i class="bx bx-check-circle me-1"></i> Seluruh Nilai Semester Sudah Lengkap
                                            </h6>
                                            <p class="mb-0">
                                                Seluruh penugasan mata pelajaran (<strong>{{ $kelengkapanSemester['complete_mengajar'] ?? 0 }}/{{ $kelengkapanSemester['total_mengajar'] ?? 0 }} Mapel-Kelas</strong>) telah memiliki nilai lengkap untuk semua siswa aktif.
                                            </p>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold" for="modal_tanggal_rapor">Tanggal Pembagian Rapor Resmi</label>
                                            <input
                                                type="date"
                                                id="modal_tanggal_rapor"
                                                name="tanggal_rapor"
                                                class="form-control"
                                                value="{{ $selectedSemester->tanggal_rapor?->format('Y-m-d') ?? now()->format('Y-m-d') }}"
                                                required
                                            />
                                            <small class="text-muted">Tanggal ini akan tercetak pada blok tanda tangan Wali Kelas di lembar rapor siswa.</small>
                                        </div>

                                        <div class="p-3 rounded border bg-light">
                                            <p class="mb-0 text-dark">
                                                Apakah Anda yakin ingin <strong>membuka publikasi E-Rapor</strong> untuk seluruh siswa pada
                                                <strong>Semester {{ ucfirst($selectedSemester->nama) }} ({{ $selectedSemester->tahunAkademik?->nama }})</strong> sekarang?
                                            </p>
                                        </div>
                                    @endif
                                @endif
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                @if ($selectedSemester->is_rapor_open)
                                    <button type="submit" class="btn btn-warning">
                                        <i class="bx bx-lock-alt me-1"></i> Ya, Tutup Akses Rapor
                                    </button>
                                @elseif ($kelengkapanSemester && $kelengkapanSemester['is_complete'])
                                    <button type="submit" class="btn btn-success">
                                        <i class="bx bx-lock-open-alt me-1"></i> Ya, Konfirmasi & Buka Rapor
                                    </button>
                                @else
                                    <button type="button" class="btn btn-success" disabled>
                                        <i class="bx bx-lock-alt me-1"></i> Nilai Belum Lengkap
                                    </button>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- Tabel Daftar Rapor Siswa --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-0">
                    Daftar Rapor Siswa {{ $selectedKelas ? '— Kelas ' . $selectedKelas->nama_lengkap : '' }}
                </h5>
            </div>
            <small class="text-muted">Total: {{ count($raporList) }} Siswa</small>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>NIS / NISN & Nama Siswa</th>
                        <th class="text-center">Mapel Dinilai</th>
                        <th class="text-center">Rata-rata</th>
                        <th class="text-center">Peringkat</th>
                        <th class="text-center">Ketidakhadiran (S/I/A)</th>
                        <th class="text-center">Catatan Wali</th>
                        <th class="text-end">Cetak Rapor</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($raporList as $idx => $payload)
                        @php
                            $siswa = $payload['siswa'];
                            $mapelTotal = $payload['nilaiMapel']->count();
                            $mapelTerisi = $payload['nilaiMapel']->whereNotNull('nilai_akhir')->count();
                            $presensi = $payload['presensi'];
                            $catatanWali = $payload['catatanWali'];
                        @endphp
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $siswa->nama }}</strong>
                                <div class="small text-muted">NIS: {{ $siswa->nis ?? '-' }} | NISN: {{ $siswa->nisn ?? '-' }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $mapelTotal > 0 && $mapelTerisi === $mapelTotal ? 'bg-label-success' : 'bg-label-warning' }}">
                                    {{ $mapelTerisi }} / {{ $mapelTotal }} Mapel
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="fw-bold">{{ $payload['rataRata'] ?? '-' }}</span>
                            </td>
                            <td class="text-center">
                                @if ($payload['peringkat'])
                                    <span class="badge bg-label-primary">#{{ $payload['peringkat'] }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-center">
                                <small class="fw-semibold">
                                    <span class="text-primary">{{ $presensi['sakit'] }} S</span> /
                                    <span class="text-info">{{ $presensi['izin'] }} I</span> /
                                    <span class="text-danger">{{ $presensi['alpa'] }} A</span>
                                </small>
                            </td>
                            <td class="text-center">
                                @if ($catatanWali?->catatan)
                                    <span class="badge bg-label-success"><i class="bx bx-check me-1"></i>Lengkap</span>
                                @else
                                    <span class="badge bg-label-secondary">Belum Diisi</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a
                                    href="{{ route($routePrefix . '.cetak-siswa', ['siswa' => $siswa->id, 'semester_id' => $selectedSemester?->id, 'kelas_akademik_id' => $selectedKelas?->id]) }}"
                                    target="_blank"
                                    class="btn btn-sm btn-primary"
                                >
                                    <i class="bx bx-printer me-1"></i> Cetak Rapor
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                Belum ada data siswa pada kelas dan periode yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
