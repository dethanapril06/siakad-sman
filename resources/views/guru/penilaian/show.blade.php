@extends('layouts.guru')

@section('title', 'Detail Penilaian')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 mb-4">
        <h4 class="fw-bold mb-0"><span class="text-muted fw-light">Pembelajaran / Penilaian /</span> Detail</h4>
        <div class="d-flex gap-2">
            <a href="{{ route('guru.nilai.edit', $penilaian) }}" class="btn btn-primary">
                <i class="bx bx-list-check me-1"></i>
                Input Nilai
            </a>
            <a href="{{ route('guru.penilaian.edit', $penilaian) }}" class="btn btn-outline-primary">
                <i class="bx bx-edit-alt me-1"></i>
                Edit
            </a>
            <a href="{{ route('guru.penilaian.index') }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif

    <div class="card mb-4">
        <h5 class="card-header">Informasi Penilaian</h5>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <small class="text-muted d-block">Judul</small>
                    <span class="fw-semibold">{{ $penilaian->judul }}</span>
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">Jenis Nilai</small>
                    <span class="fw-semibold">{{ $penilaian->jenisNilai?->nama ?? '-' }}</span>
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">Status Penilaian</small>
                    <span class="badge {{ $totalSiswa > 0 && $jumlahDinilai >= $totalSiswa ? 'bg-label-success' : ($jumlahDinilai > 0 ? 'bg-label-warning' : 'bg-label-secondary') }}">
                        {{ $jumlahDinilai }}/{{ $totalSiswa }} siswa dinilai
                    </span>
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">Tanggal</small>
                    <span class="fw-semibold">{{ $penilaian->tanggal->format('d M Y') }}</span>
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">Mengajar</small>
                    <span class="fw-semibold">
                        {{ $penilaian->mengajar?->mataPelajaran?->nama ?? '-' }}
                        - {{ $penilaian->mengajar?->kelasAkademik?->nama_lengkap ?? '-' }}
                    </span>
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">Keterangan</small>
                    <span class="fw-semibold">{{ $penilaian->keterangan ?? '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h5 class="mb-0">Nilai Siswa</h5>
            <span class="badge {{ $totalSiswa > 0 && $jumlahDinilai >= $totalSiswa ? 'bg-label-success' : ($jumlahDinilai > 0 ? 'bg-label-warning' : 'bg-label-secondary') }}">
                Progress: {{ $jumlahDinilai }}/{{ $totalSiswa }} Siswa Selesai
            </span>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th style="width: 120px;">NIS</th>
                        <th>Nama Siswa</th>
                        <th style="width: 120px;">Nilai</th>
                        <th>Catatan</th>
                        <th style="width: 140px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($anggotaAktif as $index => $anggota)
                        @php
                            $siswa = $anggota->siswa;
                            $nilai = $siswa ? $nilaiExisting->get($siswa->id) : null;
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><strong>{{ $siswa?->nis ?? '-' }}</strong></td>
                            <td>{{ $siswa?->nama ?? '-' }}</td>
                            <td>
                                @if ($nilai && $nilai->nilai !== null)
                                    <span class="badge bg-label-primary">{{ number_format((float) $nilai->nilai, 2) }}</span>
                                @else
                                    <span class="badge bg-label-secondary">Belum dinilai</span>
                                @endif
                            </td>
                            <td>{{ $nilai?->catatan ?? '-' }}</td>
                            <td class="text-center">
                                @if ($siswa && $penilaian->mengajar)
                                    <a href="{{ route('guru.nilai.siswa', ['mengajar' => $penilaian->mengajar_id, 'siswa' => $siswa->id]) }}" class="btn btn-sm btn-outline-info" title="Input / Edit Semua Nilai Siswa Ini">
                                        <i class="bx bx-edit-alt me-1"></i> Nilai Siswa
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">Belum ada siswa aktif terdaftar pada kelas ini.</td>
                        </tr>
                    @endforelse

                    @if ($anggotaNonAktif->isNotEmpty())
                        <tr class="table-light">
                            <td colspan="6" class="py-2 px-3 text-muted small fw-semibold">
                                <i class="bx bx-archive me-1"></i> Siswa Tidak Aktif / Pindah / Lulus (Arsip Nilai Lampau):
                            </td>
                        </tr>
                        @foreach ($anggotaNonAktif as $anggota)
                            @php
                                $siswa = $anggota->siswa;
                                $nilai = $siswa ? $nilaiExisting->get($siswa->id) : null;
                            @endphp
                            <tr class="text-muted bg-light">
                                <td>-</td>
                                <td>{{ $siswa?->nis ?? '-' }}</td>
                                <td>
                                    {{ $siswa?->nama ?? '-' }}
                                    <span class="badge {{ $siswa?->status === 'lulus' ? 'bg-label-info' : ($siswa?->status === 'pindah' ? 'bg-label-warning' : 'bg-label-danger') }} ms-1">
                                        {{ ucfirst($siswa?->status ?? 'Nonaktif') }}
                                    </span>
                                </td>
                                <td>
                                    @if ($nilai && $nilai->nilai !== null)
                                        <span class="badge bg-label-secondary">{{ number_format((float) $nilai->nilai, 2) }}</span>
                                    @else
                                        <small class="text-muted fst-italic">Tidak dinilai</small>
                                    @endif
                                </td>
                                <td>{{ $nilai?->catatan ?? '-' }}</td>
                                <td class="text-center">
                                    @if ($nilai && $siswa && $penilaian->mengajar)
                                        <a href="{{ route('guru.nilai.siswa', ['mengajar' => $penilaian->mengajar_id, 'siswa' => $siswa->id]) }}" class="btn btn-xs btn-outline-secondary" title="Lihat Rekap Nilai Lampau">
                                            <i class="bx bx-show me-1"></i> Arsip
                                        </a>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endsection
