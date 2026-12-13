@extends('layouts.guru')

@section('title', 'E-Rapor & Catatan Siswa')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><span class="text-muted fw-light">Wali Kelas /</span> E-Rapor & Catatan Siswa</h4>
            <span class="text-muted">Kelas: <strong>{{ $kelasWali->nama_lengkap }}</strong> ({{ $kelasWali->kelas?->jurusan?->nama ?? 'Umum' }})</span>
        </div>

        @if ($semesterAktif && $anggotaKelas->isNotEmpty())
            <a href="{{ route('wali-kelas.rapor.cetak-kelas', ['semester_id' => $semesterAktif->id]) }}" target="_blank" class="btn btn-primary">
                <i class="bx bx-printer me-1"></i> Cetak Rapor Satu Kelas ({{ $anggotaKelas->count() }} Siswa)
            </a>
        @endif
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Info Card Status Akses Rapor dari TU --}}
    <div class="card mb-4 border-start border-4 {{ $semesterAktif?->is_rapor_open ? 'border-success' : 'border-warning' }}">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar flex-shrink-0">
                        <span class="avatar-initial rounded {{ $semesterAktif?->is_rapor_open ? 'bg-label-success' : 'bg-label-warning' }}">
                            <i class="bx {{ $semesterAktif?->is_rapor_open ? 'bx-lock-open-alt' : 'bx-lock-alt' }} fs-4"></i>
                        </span>
                    </div>
                    <div>
                        <h6 class="mb-1 text-dark fw-bold">
                            Status Publikasi Rapor Siswa:
                            <span class="badge {{ $semesterAktif?->is_rapor_open ? 'bg-success' : 'bg-warning' }}">
                                {{ $semesterAktif?->is_rapor_open ? 'DIBUKA OLEH TU' : 'BELUM DIBUKA OLEH TU' }}
                            </span>
                        </h6>
                        <small class="text-muted">
                            @if ($semesterAktif?->is_rapor_open)
                                Akses rapor digital untuk siswa telah dibuka oleh Tata Usaha. Tanggal Rapor: <strong>{{ $semesterAktif->tanggal_rapor ? $semesterAktif->tanggal_rapor->format('d M Y') : 'Sesuai jadwal' }}</strong>.
                            @else
                                Bagian Tata Usaha belum membuka publikasi ke akun siswa. Anda tetap dapat mengisi ekstrakurikuler, catatan wali kelas, dan pratinjau cetak rapor.
                            @endif
                        </small>
                    </div>
                </div>

                {{-- Filter Semester --}}
                <form action="{{ route('wali-kelas.rapor.index') }}" method="GET" class="d-flex align-items-center gap-2">
                    <select name="semester_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($semesters as $sem)
                            <option value="{{ $sem->id }}" @selected((string) $semesterAktif?->id === (string) $sem->id)>
                                {{ ucfirst($sem->nama) }} - {{ $sem->tahunAkademik?->nama }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    </div>

    {{-- Tabel Daftar Siswa & Aksi Rapor --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Daftar Siswa & Kelengkapan Rapor SMA</h5>
            <small class="text-muted">Total: {{ $anggotaKelas->count() }} Siswa</small>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>NISN & Nama Siswa</th>
                        <th>Rata-rata</th>
                        <th>Peringkat</th>
                        <th>Ketidakhadiran (Hari)</th>
                        <th>Ekskul</th>
                        <th>Catatan Wali</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($anggotaKelas as $index => $anggota)
                        @php
                            $siswa = $anggota->siswa;
                            $stats = $siswaStats[$siswa->id] ?? null;
                            $catatanWali = $siswa->catatanWaliKelas->first();
                            $ekskuls = $siswa->ekstrakurikulerRapors;
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $siswa->nama }}</strong>
                                <div class="small text-muted">NIS: {{ $siswa->nis ?? '-' }} | NISN: {{ $siswa->nisn ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $stats && $stats['rata_rata'] >= 75 ? 'bg-label-success' : 'bg-label-warning' }} fs-6">
                                    {{ $stats['rata_rata'] ?? '-' }}
                                </span>
                            </td>
                            <td>
                                @if ($stats && $stats['rank'])
                                    <span class="badge bg-label-primary">#{{ $stats['rank'] }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if ($stats)
                                    <small class="fw-semibold">
                                        <span class="text-primary">{{ $stats['presensi']['sakit'] }} S</span> /
                                        <span class="text-info">{{ $stats['presensi']['izin'] }} I</span> /
                                        <span class="text-danger">{{ $stats['presensi']['alpa'] }} A</span>
                                    </small>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if ($ekskuls->isNotEmpty())
                                    <span class="badge bg-label-info">{{ $ekskuls->count() }} Kegiatan</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td>
                                @if ($catatanWali && $catatanWali->catatan)
                                    <span class="text-truncate d-inline-block text-success fw-semibold" style="max-width: 160px;" title="{{ $catatanWali->catatan }}">
                                        <i class="bx bx-check-circle me-1"></i> Terisi
                                    </span>
                                @else
                                    <span class="badge bg-label-secondary">Belum Diisi</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalCatatan{{ $siswa->id }}" title="Kelola Ekskul, Absensi & Catatan">
                                        <i class="bx bx-edit me-1"></i> Kelola
                                    </button>

                                    <a href="{{ route('wali-kelas.rapor.cetak', ['siswa' => $siswa->id, 'semester_id' => $semesterAktif?->id]) }}" target="_blank" class="btn btn-sm btn-primary" title="Cetak Lembar Rapor SMA">
                                        <i class="bx bx-printer me-1"></i> Rapor
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">Data siswa belum tersedia di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL KELOLA DATA PELENGKAP RAPOR SISWA --}}
    @foreach ($anggotaKelas as $anggota)
        @php
            $siswa = $anggota->siswa;
            $stats = $siswaStats[$siswa->id] ?? null;
            $catatanWali = $siswa->catatanWaliKelas->first();
            $ekskulRows = $siswa->ekstrakurikulerRapors->values();
        @endphp
        <div class="modal fade" id="modalCatatan{{ $siswa->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form action="{{ route('wali-kelas.rapor.catatan', $siswa) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="semester_id" value="{{ $semesterAktif?->id }}">

                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title mb-0">Kelola Rapor: {{ $siswa->nama }}</h5>
                                <small class="text-muted">NIS: {{ $siswa->nis ?? '-' }} | NISN: {{ $siswa->nisn ?? '-' }}</small>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body">
                            {{-- 1. KEGIATAN EKSTRAKURIKULER --}}
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-bold mb-0">1. Kegiatan Ekstrakurikuler</label>
                                <button type="button" class="btn btn-xs btn-outline-primary btn-add-ekskul" data-container="ekskulContainer{{ $siswa->id }}">
                                    <i class="bx bx-plus"></i> Tambah Kegiatan
                                </button>
                            </div>
                            <div id="ekskulContainer{{ $siswa->id }}" class="mb-4">
                                @forelse ($ekskulRows as $eIdx => $ekskul)
                                    <div class="row g-2 align-items-start mb-2 ekskul-item">
                                        <div class="col-md-4">
                                            <input type="text" class="form-control form-control-sm" name="ekskul[{{ $eIdx }}][nama_ekskul]" value="{{ $ekskul->nama_ekskul }}" placeholder="Nama Ekskul (misal: Pramuka)">
                                        </div>
                                        <div class="col-md-3">
                                            <select class="form-select form-select-sm" name="ekskul[{{ $eIdx }}][predikat]">
                                                @foreach (['Sangat Baik', 'Baik', 'Cukup', 'Kurang'] as $pred)
                                                    <option value="{{ $pred }}" @selected($ekskul->predikat === $pred)>{{ $pred }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control form-control-sm" name="ekskul[{{ $eIdx }}][keterangan]" value="{{ $ekskul->keterangan }}" placeholder="Keterangan capaian ekskul">
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-remove-ekskul" title="Hapus baris">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                @empty
                                    <div class="row g-2 align-items-start mb-2 ekskul-item">
                                        <div class="col-md-4">
                                            <input type="text" class="form-control form-control-sm" name="ekskul[0][nama_ekskul]" placeholder="Nama Ekskul (misal: Pramuka)">
                                        </div>
                                        <div class="col-md-3">
                                            <select class="form-select form-select-sm" name="ekskul[0][predikat]">
                                                <option value="Sangat Baik">Sangat Baik</option>
                                                <option value="Baik" selected>Baik</option>
                                                <option value="Cukup">Cukup</option>
                                                <option value="Kurang">Kurang</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control form-control-sm" name="ekskul[0][keterangan]" placeholder="Keterangan capaian ekskul">
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-remove-ekskul" title="Hapus baris">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endforelse
                            </div>

                            <hr>

                            {{-- 2. VERIFIKASI HARI KETIDAKHADIRAN --}}
                            <label class="form-label fw-bold mb-1">2. Rekap Ketidakhadiran di Rapor (Satuan Hari)</label>
                            <small class="text-muted d-block mb-2">
                                Kosongkan apabila ingin memakai hasil hitung otomatis dari presensi harian (Sakit: <strong>{{ $stats['presensi']['sakit_auto'] ?? 0 }}</strong> hari, Izin: <strong>{{ $stats['presensi']['izin_auto'] ?? 0 }}</strong> hari, Tanpa Keterangan: <strong>{{ $stats['presensi']['alpa_auto'] ?? 0 }}</strong> hari).
                            </small>
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label small" for="sakit_override_{{ $siswa->id }}">Sakit (hari)</label>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        data-numeric-only
                                        class="form-control form-control-sm"
                                        id="sakit_override_{{ $siswa->id }}"
                                        name="sakit_override"
                                        value="{{ $catatanWali?->sakit_override }}"
                                        placeholder="Otomatis: {{ $stats['presensi']['sakit_auto'] ?? 0 }}"
                                    />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small" for="izin_override_{{ $siswa->id }}">Izin (hari)</label>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        data-numeric-only
                                        class="form-control form-control-sm"
                                        id="izin_override_{{ $siswa->id }}"
                                        name="izin_override"
                                        value="{{ $catatanWali?->izin_override }}"
                                        placeholder="Otomatis: {{ $stats['presensi']['izin_auto'] ?? 0 }}"
                                    />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small" for="alpa_override_{{ $siswa->id }}">Tanpa Keterangan (hari)</label>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        data-numeric-only
                                        class="form-control form-control-sm"
                                        id="alpa_override_{{ $siswa->id }}"
                                        name="alpa_override"
                                        value="{{ $catatanWali?->alpa_override }}"
                                        placeholder="Otomatis: {{ $stats['presensi']['alpa_auto'] ?? 0 }}"
                                    />
                                </div>
                            </div>

                            <hr>

                            {{-- 3. CATATAN WALI KELAS & KEPUTUSAN --}}
                            <div class="mb-3">
                                <label class="form-label fw-bold" for="catatan{{ $siswa->id }}">3. Catatan Wali Kelas</label>
                                <textarea class="form-control" id="catatan{{ $siswa->id }}" name="catatan" rows="3" placeholder="Tuliskan catatan perkembangan akademik, karakter, dan motivasi belajar siswa...">{{ $catatanWali?->catatan }}</textarea>
                            </div>

                            <div class="mb-1">
                                <label class="form-label fw-bold" for="status_kenaikan{{ $siswa->id }}">4. Keputusan Kenaikan Kelas / Kelulusan (Semester Genap)</label>
                                <input
                                    type="text"
                                    list="opsiKenaikanList"
                                    class="form-control"
                                    id="status_kenaikan{{ $siswa->id }}"
                                    name="status_kenaikan"
                                    value="{{ $catatanWali?->status_kenaikan }}"
                                    placeholder="Pilih atau ketik keputusan (misal: Naik ke Kelas XI)"
                                />
                                <small class="text-muted">Akan ditampilkan pada kotak keputusan akhir tahun di lembar rapor Semester Genap.</small>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Data Rapor</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    <datalist id="opsiKenaikanList">
        <option value="Naik ke Kelas XI (Sebelas)"></option>
        <option value="Naik ke Kelas XII (Dua Belas)"></option>
        <option value="Tinggal di Kelas X (Sepuluh)"></option>
        <option value="Tinggal di Kelas XI (Sebelas)"></option>
        <option value="LULUS dari Satuan Pendidikan"></option>
        <option value="TIDAK LULUS"></option>
    </datalist>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-add-ekskul').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var container = document.getElementById(btn.getAttribute('data-container'));
            if (!container) return;

            var idx = container.querySelectorAll('.ekskul-item').length + Date.now();
            var row = document.createElement('div');
            row.className = 'row g-2 align-items-start mb-2 ekskul-item';
            row.innerHTML =
                '<div class="col-md-4">' +
                    '<input type="text" class="form-control form-control-sm" name="ekskul[' + idx + '][nama_ekskul]" placeholder="Nama Ekskul (misal: OSIS)">' +
                '</div>' +
                '<div class="col-md-3">' +
                    '<select class="form-select form-select-sm" name="ekskul[' + idx + '][predikat]">' +
                        '<option value="Sangat Baik">Sangat Baik</option>' +
                        '<option value="Baik" selected>Baik</option>' +
                        '<option value="Cukup">Cukup</option>' +
                        '<option value="Kurang">Kurang</option>' +
                    '</select>' +
                '</div>' +
                '<div class="col-md-4">' +
                    '<input type="text" class="form-control form-control-sm" name="ekskul[' + idx + '][keterangan]" placeholder="Keterangan capaian ekskul">' +
                '</div>' +
                '<div class="col-md-1 text-end">' +
                    '<button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-remove-ekskul" title="Hapus baris"><i class="bx bx-trash"></i></button>' +
                '</div>';

            container.appendChild(row);
        });
    });

    document.addEventListener('click', function (e) {
        var removeBtn = e.target.closest('.btn-remove-ekskul');
        if (!removeBtn) return;

        var item = removeBtn.closest('.ekskul-item');
        var container = item ? item.parentElement : null;
        if (!item || !container) return;

        if (container.querySelectorAll('.ekskul-item').length > 1) {
            item.remove();
        } else {
            item.querySelectorAll('input').forEach(function (inp) { inp.value = ''; });
        }
    });
});
</script>
@endpush
