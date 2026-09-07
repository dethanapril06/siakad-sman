@extends('layouts.guru')

@section('title', 'Laporan Keterlambatan - Wali Kelas')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <span class="text-muted fw-light">Wali Kelas /</span> Laporan Keterlambatan
            </h4>
            <span class="text-muted">Kelas: {{ $kelasWali->nama_lengkap }} ({{ $selectedSemester?->nama_lengkap ?? 'Semester Aktif' }})</span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('wali-kelas.laporan-keterlambatan.cetak', request()->query()) }}" target="_blank" class="btn btn-primary">
                <i class="bx bx-printer me-1"></i> Cetak Laporan Keterlambatan
            </a>
            <a href="{{ route('wali-kelas.absensi.index') }}" class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i> Kembali ke Presensi
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="bx bx-filter-alt me-1 text-primary"></i> Filter Keterlambatan
            </h5>
            @if (request()->hasAny(['semester_id', 'mata_pelajaran_id', 'siswa_id', 'tanggal_mulai', 'tanggal_selesai']))
                <a href="{{ route('wali-kelas.laporan-keterlambatan.index') }}" class="btn btn-sm btn-outline-danger">
                    <i class="bx bx-reset me-1"></i> Reset Filter
                </a>
            @endif
        </div>
        <div class="card-body">
            <form action="{{ route('wali-kelas.laporan-keterlambatan.index') }}" method="GET">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label" for="semester_id">Semester</label>
                        <select name="semester_id" id="semester_id" class="form-select">
                            @foreach ($semesters as $sem)
                                <option value="{{ $sem->id }}" @selected((string) $semesterId === (string) $sem->id)>
                                    {{ $sem->nama_lengkap }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="mata_pelajaran_id">Mata Pelajaran</label>
                        <select name="mata_pelajaran_id" id="mata_pelajaran_id" class="form-select">
                            <option value="">Semua Mata Pelajaran</option>
                            @foreach ($mataPelajarans as $mapel)
                                <option value="{{ $mapel->id }}" @selected((string) $mataPelajaranId === (string) $mapel->id)>
                                    {{ $mapel->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="siswa_id">Siswa</label>
                        <select name="siswa_id" id="siswa_id" class="form-select">
                            <option value="">Semua Siswa</option>
                            @foreach ($siswas as $s)
                                <option value="{{ $s->id }}" @selected((string) $siswaId === (string) $s->id)>
                                    {{ $s->nama }} ({{ $s->nis ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="{{ request('tanggal_mulai') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" class="form-control" value="{{ request('tanggal_selesai') }}">
                    </div>
                    <div class="col-md-9 d-flex align-items-end justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bx bx-search me-1"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Ringkasan Statistik Keterlambatan --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="avatar flex-shrink-0">
                        <span class="avatar-initial rounded bg-label-warning"><i class="bx bx-time-five fs-4"></i></span>
                    </div>
                    <div>
                        <small class="text-muted d-block">Total Terlambat</small>
                        <h4 class="mb-0 text-warning fw-bold">{{ $keterlambatans->count() }} Kali</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="avatar flex-shrink-0">
                        <span class="avatar-initial rounded bg-label-danger"><i class="bx bx-user-x fs-4"></i></span>
                    </div>
                    <div>
                        <small class="text-muted d-block">Siswa Pernah Terlambat</small>
                        <h4 class="mb-0 text-danger fw-bold">{{ $keterlambatans->pluck('siswa_id')->unique()->count() }} Orang</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="avatar flex-shrink-0">
                        <span class="avatar-initial rounded bg-label-info"><i class="bx bx-book-bookmark fs-4"></i></span>
                    </div>
                    <div>
                        <small class="text-muted d-block">Mata Pelajaran Terdampak</small>
                        <h4 class="mb-0 text-info fw-bold">{{ $keterlambatans->pluck('pertemuan.mengajar.mata_pelajaran_id')->unique()->count() }} Mapel</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="avatar flex-shrink-0">
                        <span class="avatar-initial rounded bg-label-primary"><i class="bx bx-group fs-4"></i></span>
                    </div>
                    <div>
                        <small class="text-muted d-block">Total Siswa Kelas</small>
                        <h4 class="mb-0 text-primary fw-bold">{{ $siswas->count() }} Siswa</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel Riwayat Keterlambatan --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h5 class="mb-0">Daftar Kejadian Keterlambatan</h5>
            <span class="badge bg-label-primary">{{ $keterlambatans->count() }} Data Ditemukan</span>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Tanggal</th>
                        <th>Pertemuan</th>
                        <th>Siswa</th>
                        <th>Mata Pelajaran</th>
                        <th>Guru Pengampu</th>
                        <th>Keterangan / Alasan</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($keterlambatans as $index => $row)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $row->pertemuan?->tanggal ? \Carbon\Carbon::parse($row->pertemuan->tanggal)->isoFormat('D MMMM Y') : '-' }}</strong>
                            </td>
                            <td>
                                <span class="badge bg-label-info">
                                    Pertemuan {{ $row->pertemuan?->pertemuan_ke ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <strong>{{ $row->siswa?->nama ?? '-' }}</strong>
                                <div class="small text-muted">NIS: {{ $row->siswa?->nis ?? '-' }}</div>
                            </td>
                            <td>{{ $row->pertemuan?->mengajar?->mataPelajaran?->nama ?? '-' }}</td>
                            <td>{{ $row->pertemuan?->mengajar?->guru?->nama ?? '-' }}</td>
                            <td>{{ $row->keterangan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bx bx-check-circle fs-1 text-success d-block mb-2"></i>
                                Tidak ada catatan siswa terlambat pada kelas ini untuk kriteria yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
