<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rapor Kelas {{ $kelasAkademik->nama_lengkap }} - {{ $semester->tahunAkademik?->nama }}</title>
    <link rel="stylesheet" href="{{ asset('template/assets/vendor/fonts/boxicons.css') }}" />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    @include('rapor.partials.styles-sma')
</head>
<body>
@php
    $user = auth()->user();
    if ($user?->isKepalaSekolah()) {
        $backRoute = route('kepala-sekolah.laporan.rapor.index', ['semester_id' => $semester->id, 'kelas_akademik_id' => $kelasAkademik->id]);
    } elseif ($user?->isPegawaiTu()) {
        $backRoute = route('pegawai-tu.laporan.rapor.index', ['semester_id' => $semester->id, 'kelas_akademik_id' => $kelasAkademik->id]);
    } else {
        $backRoute = route('wali-kelas.rapor.index', ['semester_id' => $semester->id]);
    }
@endphp

    <div class="no-print-bar">
        <div>
            <strong>Cetak Massal Rapor Siswa — Kelas {{ $kelasAkademik->nama_lengkap }}</strong>
            <div style="font-size: 8.5pt; color: #666;">
                Total: {{ count($raporList) }} Siswa | Semester {{ ucfirst($semester->nama) }} {{ $semester->tahunAkademik?->nama }} (Format A4)
            </div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ $backRoute }}" onclick="handleBack(event)" class="btn-back">Kembali</a>
            <button onclick="window.print()" class="btn-print">
                <i class="bx bx-printer"></i> Cetak Semua ({{ count($raporList) }} Siswa)
            </button>
        </div>
    </div>

    {{-- RUNNING FOOTER CETAK MASSAL: Muncul tepat di bagian bawah setiap halaman A4 --}}
    <div class="print-running-footer">
        <span>Kelas {{ $kelasAkademik->nama_lengkap }} | Wali Kelas: {{ $kelasAkademik->waliKelas?->nama ?? '-' }}</span>
        <span>E-Rapor {{ $sekolahSetting->nama_sekolah }} — Semester {{ ucfirst($semester->nama) }} {{ $semester->tahunAkademik?->nama ?? '' }}</span>
    </div>

    @forelse ($raporList as $payload)
        @include('rapor.partials.lembar-rapor-sma', array_merge($payload, [
            'pageBreakAfter' => ! $loop->last,
        ]))
    @empty
        <div class="rapor-sheet">
            <p class="text-center" style="margin-top: 40px;">Belum ada anggota siswa pada kelas ini.</p>
        </div>
    @endforelse

    <script>
        function handleBack(event) {
            if (window.opener && window.history.length <= 1) {
                event.preventDefault();
                window.close();
                return;
            }
            if (window.history.length > 1 && document.referrer && document.referrer.includes(window.location.host)) {
                event.preventDefault();
                window.history.back();
            }
        }
    </script>
</body>
</html>
