<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor Siswa - {{ $siswa->nama }} - {{ $semester?->tahunAkademik?->nama }}</title>
    <link rel="stylesheet" href="{{ asset('template/assets/vendor/fonts/boxicons.css') }}" />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    @include('rapor.partials.styles-sma')
</head>
<body>
@php
    $user = auth()->user();
    if ($user?->isSiswa()) {
        $backRoute = route('siswa.rapor.index', ['semester_id' => $semester?->id]);
    } elseif ($user?->isKepalaSekolah()) {
        $backRoute = route('kepala-sekolah.laporan.rapor.index', ['semester_id' => $semester?->id, 'kelas_akademik_id' => $kelasAkademik?->id]);
    } elseif ($user?->isPegawaiTu()) {
        $backRoute = route('pegawai-tu.laporan.rapor.index', ['semester_id' => $semester?->id, 'kelas_akademik_id' => $kelasAkademik?->id]);
    } else {
        $backRoute = route('wali-kelas.rapor.index', ['semester_id' => $semester?->id]);
    }
@endphp

    <div class="no-print-bar">
        <div>
            <strong>Lembar Laporan Hasil Belajar Siswa (Rapor SMA)</strong>
            <div style="font-size: 8.5pt; color: #666;">{{ $siswa->nama }} — {{ $kelasAkademik?->nama_lengkap ?? '-' }} (Siap Cetak A4)</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ $backRoute }}" onclick="handleBack(event)" class="btn-back">Kembali</a>
            <button onclick="window.print()" class="btn-print">
                <i class="bx bx-printer"></i> Cetak / Simpan PDF
            </button>
        </div>
    </div>

    {{-- RUNNING FOOTER CETAK: Otomatis muncul tepat di batas bawah setiap halaman (Halaman 1, Halaman 2, dst.) --}}
    <div class="print-running-footer">
        <span>{{ $kelasAkademik?->nama_lengkap ?? '-' }} | {{ strtoupper($siswa->nama) }} | NIS: {{ $siswa->nis ?? '-' }}</span>
        <span>E-Rapor {{ $sekolahSetting->nama_sekolah }} — Semester {{ $semesterLabel ?? ($semester?->nama ? ucfirst($semester->nama) : '-') }} {{ $semester?->tahunAkademik?->nama ?? '' }}</span>
    </div>

    @include('rapor.partials.lembar-rapor-sma', ['pageBreakAfter' => false])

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
