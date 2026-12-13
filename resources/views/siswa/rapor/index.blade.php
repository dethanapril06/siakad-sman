@extends('layouts.siswa')

@section('title', 'Rapor Digital Saya')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><span class="text-muted fw-light">Siswa /</span> Rapor Digital Saya</h4>
            <span class="text-muted">Laporan Hasil Belajar (Rapor SMA) Semester</span>
        </div>

        {{-- Filter Semester --}}
        <form action="{{ route('siswa.rapor.index') }}" method="GET" class="d-flex align-items-center gap-2">
            <select name="semester_id" class="form-select" onchange="this.form.submit()">
                @foreach ($semesters as $sem)
                    <option value="{{ $sem->id }}" @selected((string) $semesterAktif?->id === (string) $sem->id)>
                        {{ ucfirst($sem->nama) }} - {{ $sem->tahunAkademik?->nama }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    @if (! $isRaporOpen)
        {{-- Kondisi Rapor Belum Dibuka Oleh TU --}}
        <div class="card text-center py-5">
            <div class="card-body">
                <div class="avatar avatar-xl bg-label-warning mx-auto mb-4" style="width: 72px; height: 72px;">
                    <span class="avatar-initial rounded-circle bg-label-warning">
                        <i class="bx bx-lock-alt fs-1"></i>
                    </span>
                </div>
                <h4 class="card-title text-dark mb-2">Pencetakan Rapor Belum Dibuka</h4>
                <p class="text-muted mx-auto mb-4" style="max-width: 540px;">
                    Akses publikasi lembar rapor resmi untuk <strong>Semester {{ $semesterAktif?->nama ? ucfirst($semesterAktif->nama) : '' }} ({{ $semesterAktif?->tahunAkademik?->nama }})</strong> saat ini masih dalam proses finalisasi nilai dan belum dibuka oleh Bagian Tata Usaha.
                </p>
                <div class="d-inline-flex align-items-center gap-2 alert alert-warning py-2 px-3 mb-0">
                    <i class="bx bx-info-circle"></i>
                    <span>Silakan cek secara berkala atau hubungi Wali Kelas Anda untuk informasi jadwal pembagian rapor.</span>
                </div>
            </div>
        </div>
    @elseif (empty($raporData))
        <div class="card text-center py-5">
            <div class="card-body">
                <h5 class="text-dark mb-1">Data Rapor Belum Tersedia</h5>
                <p class="text-muted mb-0">Anda belum terdaftar pada kelas akademik di semester yang dipilih.</p>
            </div>
        </div>
    @else
        {{-- Ringkasan Identitas & Statistik --}}
        <div class="row mb-4">
            <div class="col-lg-8 mb-4 mb-lg-0">
                <div class="card h-100 bg-primary text-white">
                    <div class="card-body d-flex flex-column justify-content-between p-4">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="badge bg-white text-primary fw-bold">E-Rapor Resmi SMA</span>
                                <span class="badge bg-white bg-opacity-25 text-white">
                                    Fase {{ $raporData['fase'] ?? 'E' }} • Semester {{ $raporData['semesterLabel'] ?? ucfirst($semesterAktif->nama) }}
                                </span>
                                <span class="badge bg-white bg-opacity-25 text-white">
                                    {{ $semesterAktif->tahunAkademik?->nama }}
                                </span>
                            </div>
                            <h3 class="card-title text-white mb-2">{{ $siswa->nama }}</h3>
                            <p class="mb-0 text-white text-opacity-75">
                                NIS / NISN: {{ $siswa->nis ?? '-' }} / {{ $siswa->nisn ?? '-' }} |
                                Kelas: {{ $raporData['kelasAkademik']?->nama_lengkap ?? '-' }} |
                                Wali Kelas: {{ $raporData['kelasAkademik']?->waliKelas?->nama ?? '-' }}
                            </p>
                        </div>
                        <div class="pt-4 mt-3 border-top border-white border-opacity-25 d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <span class="text-white text-opacity-75 small">
                                <i class="bx bx-calendar me-1"></i> Tanggal Rapor: {{ $semesterAktif->tanggal_rapor ? $semesterAktif->tanggal_rapor->format('d M Y') : 'Sesuai agenda sekolah' }}
                            </span>
                            <a href="{{ route('siswa.rapor.cetak', ['semester_id' => $semesterAktif->id]) }}" target="_blank" class="btn btn-light text-primary fw-bold shadow-sm">
                                <i class="bx bx-printer me-1"></i> Cetak Lembar Rapor (A4 / PDF)
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column justify-content-around">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <span class="text-muted d-block small">Rata-rata Nilai Akhir</span>
                                <h2 class="mb-0 fw-bold text-primary">{{ $raporData['rataRata'] ?? '-' }}</h2>
                            </div>
                            <div class="avatar">
                                <span class="avatar-initial rounded bg-label-primary"><i class="bx bx-award fs-3"></i></span>
                            </div>
                        </div>

                        <div class="pt-2 border-top">
                            <span class="text-muted d-block small mb-2">Rekap Ketidakhadiran (Hari):</span>
                            <div class="d-flex justify-content-between text-center">
                                <div class="px-2">
                                    <small class="text-muted d-block">Sakit</small>
                                    <strong class="text-primary">{{ $raporData['presensi']['sakit'] ?? 0 }} hari</strong>
                                </div>
                                <div class="px-2">
                                    <small class="text-muted d-block">Izin</small>
                                    <strong class="text-info">{{ $raporData['presensi']['izin'] ?? 0 }} hari</strong>
                                </div>
                                <div class="px-2">
                                    <small class="text-muted d-block">Tanpa Ket.</small>
                                    <strong class="text-danger">{{ $raporData['presensi']['alpa'] ?? 0 }} hari</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabel Capaian Nilai Rapor SMA (Terkelompok) --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Capaian Hasil Belajar Mata Pelajaran</h5>
                <span class="badge bg-label-primary">Format Rapor SMA</span>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 60px;">No</th>
                            <th style="width: 32%;">Mata Pelajaran</th>
                            <th class="text-center" style="width: 120px;">Nilai Akhir</th>
                            <th>Capaian Kompetensi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($raporData['nilaiKelompok'] ?? [] as $group)
                            <tr class="table-secondary">
                                <td colspan="4" class="fw-bold text-dark">{{ $group['title'] }}</td>
                            </tr>
                            @foreach ($group['items'] as $idx => $item)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="fw-semibold">{{ $item['mata_pelajaran']->nama }}</td>
                                    <td class="text-center">
                                        <span class="fw-bold fs-6 {{ ($item['nilai_akhir_bulat'] ?? 0) >= 75 ? 'text-primary' : 'text-danger' }}">
                                            {{ $item['nilai_akhir_bulat'] ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-dark d-block">{{ $item['capaian_kompetensi'] }}</small>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4">Data nilai belum tersedia pada semester ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Kegiatan Ekstrakurikuler & Catatan Wali Kelas --}}
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Kegiatan Ekstrakurikuler</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;" class="text-center">No</th>
                                    <th>Kegiatan</th>
                                    <th class="text-center">Predikat</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($raporData['ekstrakurikulers'] ?? [] as $idx => $ekskul)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td class="fw-semibold">{{ $ekskul->nama_ekskul }}</td>
                                        <td class="text-center"><span class="badge bg-label-info">{{ $ekskul->predikat }}</span></td>
                                        <td><small>{{ $ekskul->keterangan ?: '-' }}</small></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">Tidak ada catatan kegiatan ekstrakurikuler pada semester ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Catatan Wali Kelas</h5>
                    </div>
                    <div class="card-body">
                        <div class="p-3 bg-light rounded border">
                            <p class="mb-0 text-dark">
                                {{ $raporData['catatanWali']?->catatan ?: 'Belum ada catatan khusus dari Wali Kelas.' }}
                            </p>
                        </div>

                        @if ($raporData['catatanWali']?->status_kenaikan)
                            <div class="mt-3 p-3 rounded border border-primary bg-label-primary">
                                <small class="d-block text-uppercase fw-semibold mb-1">Keputusan Akhir Tahun Pelajaran</small>
                                <div class="fw-bold fs-6">
                                    <i class="bx bx-check-shield me-1"></i> {{ $raporData['catatanWali']->status_kenaikan }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
