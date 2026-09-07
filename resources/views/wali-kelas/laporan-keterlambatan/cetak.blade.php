<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keterlambatan Siswa - Kelas {{ $kelasWali->nama_lengkap }}</title>
    <link rel="stylesheet" href="{{ asset('template/assets/vendor/fonts/boxicons.css') }}" />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; font-family: 'Public Sans', Arial, sans-serif; }
        body { background-color: #f5f5f9; margin: 0; padding: 20px; color: #333; }
        .no-print-bar {
            max-width: 1000px; margin: 0 auto 20px auto; display: flex; justify-content: space-between;
            align-items: center; background: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }
        .btn-print { background: #696cff; color: #fff; border: none; padding: 8px 18px; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-back { background: #e7e7ff; color: #696cff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; }
        .report-page { max-width: 1000px; margin: 0 auto; background: #fff; padding: 35px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border-radius: 4px; }
        .kop-surat { border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px; text-align: center; }
        .kop-surat h4 { margin: 0; font-size: 11pt; font-weight: 600; text-transform: uppercase; }
        .kop-surat h2 { margin: 3px 0; font-size: 14pt; font-weight: 700; text-transform: uppercase; }
        .kop-surat p { margin: 2px 0; font-size: 8.5pt; color: #444; }
        .report-title { text-align: center; margin-bottom: 15px; }
        .report-title h3 { margin: 0; font-size: 12pt; font-weight: 700; text-transform: uppercase; }
        .meta-table { width: 100%; margin-bottom: 15px; font-size: 8.5pt; }
        .meta-table td { padding: 3px 0; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 8pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 5px 6px; text-align: center; }
        .data-table th { background-color: #f0f0f0; font-weight: 700; }
        .text-start { text-align: left !important; }
        .fw-bold { font-weight: 700; }
        .ttd-table { width: 100%; margin-top: 25px; font-size: 9pt; border-collapse: collapse; }
        .ttd-table td { text-align: center; vertical-align: top; width: 50%; }
        .ttd-space { height: 60px; }
        .summary-box { background: #fafafa; border: 1px solid #ddd; padding: 10px 15px; margin-bottom: 15px; border-radius: 4px; font-size: 8.5pt; }
        @media print {
            body { background: #fff; padding: 0; color: #000; }
            .no-print-bar { display: none !important; }
            .report-page { box-shadow: none; padding: 0; max-width: 100%; margin: 0; }
            .data-table th { background-color: #eee !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .summary-box { border: 1px solid #999; }
        }
    </style>
</head>
<body>
    @php
        $backRoute = route('wali-kelas.laporan-keterlambatan.index', request()->query());
    @endphp

    <div class="no-print-bar">
        <div>
            <strong>Laporan Keterlambatan Siswa - Kelas {{ $kelasWali->nama_lengkap }}</strong>
            <div style="font-size: 8.5pt; color: #777;">Format Siap Cetak (Wali Kelas)</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ $backRoute }}" onclick="handleBack(event, '{{ $backRoute }}')" class="btn-back">Kembali</a>
            <button onclick="window.print()" class="btn-print">
                <i class="bx bx-printer"></i> Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="report-page">
        {{-- KOP SURAT --}}
        <div class="kop-surat">
            <div style="display: flex; align-items: center; justify-content: center; gap: 15px; margin-bottom: 5px;">
                @if ($sekolahSetting->logo)
                    <img src="{{ asset('storage/' . $sekolahSetting->logo) }}" alt="Logo" style="height: 60px; object-fit: contain;">
                @endif
                <div>
                    <h4>{{ $sekolahSetting->nama_instansi }}</h4>
                    <h4>{{ $sekolahSetting->nama_dinas }}</h4>
                    <h2>{{ $sekolahSetting->nama_sekolah }}</h2>
                </div>
            </div>
            <p>{{ $sekolahSetting->alamat }} | Telepon: {{ $sekolahSetting->telepon ?? '-' }} | Email: {{ $sekolahSetting->email ?? '-' }}</p>
        </div>

        {{-- JUDUL LAPORAN --}}
        <div class="report-title">
            <h3>REKAPITULASI CATATAN KETERLAMBATAN SISWA</h3>
            <p style="margin: 3px 0; font-size: 9pt;">Portal Wali Kelas</p>
        </div>

        {{-- IDENTITAS / META --}}
        <table class="meta-table">
            <tr>
                <td style="width: 18%;"><strong>Kelas / Rombel</strong></td>
                <td style="width: 2%;">:</td>
                <td style="width: 40%; font-weight: 600;">{{ $kelasWali->nama_lengkap }}</td>
                <td style="width: 18%;"><strong>Semester / T.A.</strong></td>
                <td style="width: 2%;">:</td>
                <td>{{ $selectedSemester?->nama_lengkap ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Wali Kelas</strong></td>
                <td>:</td>
                <td>{{ $guru->nama }}</td>
                <td><strong>Total Kejadian</strong></td>
                <td>:</td>
                <td><strong>{{ $keterlambatans->count() }} Kali Terlambat</strong></td>
            </tr>
            @if ($selectedMataPelajaran || $selectedSiswa || $tanggalMulai || $tanggalSelesai)
                <tr>
                    <td><strong>Filter Khusus</strong></td>
                    <td>:</td>
                    <td colspan="4">
                        @if ($selectedMataPelajaran) Mapel: <u>{{ $selectedMataPelajaran->nama }}</u> &nbsp;|&nbsp; @endif
                        @if ($selectedSiswa) Siswa: <u>{{ $selectedSiswa->nama }} ({{ $selectedSiswa->nis ?? '-' }})</u> &nbsp;|&nbsp; @endif
                        @if ($tanggalMulai || $tanggalSelesai) Periode: <u>{{ $tanggalMulai ? \Carbon\Carbon::parse($tanggalMulai)->format('d/m/Y') : 'Awal' }} s/d {{ $tanggalSelesai ? \Carbon\Carbon::parse($tanggalSelesai)->format('d/m/Y') : 'Sekarang' }}</u> @endif
                    </td>
                </tr>
            @endif
        </table>

        @if ($rekapPerSiswa->isNotEmpty() && ! $selectedSiswa)
            {{-- Rekap Siswa Terbanyak Terlambat --}}
            <div class="summary-box">
                <strong><i class="bx bx-info-circle me-1"></i> Rekapitulasi Siswa Terlambat ({{ $rekapPerSiswa->count() }} Siswa):</strong>
                <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 6px;">
                    @foreach ($rekapPerSiswa as $item)
                        <span style="background: #eee; padding: 2px 8px; border-radius: 4px; border: 1px solid #ccc;">
                            <strong>{{ $item['siswa']?->nama }}</strong>: {{ $item['jumlah'] }}x
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- DATA TABEL DETAIL --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 30px;">No</th>
                    <th style="width: 80px;">Tanggal</th>
                    <th style="width: 75px;">Pertemuan</th>
                    <th style="width: 80px;">NIS</th>
                    <th class="text-start" style="min-width: 140px;">Nama Siswa</th>
                    <th class="text-start">Mata Pelajaran</th>
                    <th class="text-start">Guru Pengampu</th>
                    <th class="text-start">Alasan / Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($keterlambatans as $idx => $row)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $row->pertemuan?->tanggal ? \Carbon\Carbon::parse($row->pertemuan->tanggal)->format('d/m/Y') : '-' }}</td>
                        <td>Ke-{{ $row->pertemuan?->pertemuan_ke ?? '-' }}</td>
                        <td>{{ $row->siswa?->nis ?? '-' }}</td>
                        <td class="text-start fw-bold">{{ $row->siswa?->nama ?? '-' }}</td>
                        <td class="text-start">{{ $row->pertemuan?->mengajar?->mataPelajaran?->nama ?? '-' }}</td>
                        <td class="text-start">{{ $row->pertemuan?->mengajar?->guru?->nama ?? '-' }}</td>
                        <td class="text-start">{{ $row->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding: 20px;">Tidak ada catatan keterlambatan siswa untuk filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- TANDA TANGAN RESMI --}}
        <table class="ttd-table">
            <tr>
                <td>
                    Mengetahui,<br>
                    Kepala Sekolah
                    <div class="ttd-space"></div>
                    <strong><u>{{ $kepalaSekolah?->nama ?? $sekolahSetting->kepala_sekolah_nama }}</u></strong><br>
                    NIP. {{ $kepalaSekolah?->nip ?? $sekolahSetting->kepala_sekolah_nip ?? '-' }}
                </td>
                <td>
                    {{ $sekolahSetting->kepala_sekolah_ttd_lokasi ?? 'Kupang' }}, {{ \Carbon\Carbon::now()->isoFormat('D MMMM Y') }}<br>
                    Wali Kelas {{ $kelasWali->nama_lengkap }}
                    <div class="ttd-space"></div>
                    <strong><u>{{ $guru->nama }}</u></strong><br>
                    NIP. {{ $guru->nip ?? '-' }}
                </td>
            </tr>
        </table>
    </div>

    <script>
        function handleBack(event, fallbackUrl) {
            if (window.opener || window.history.length <= 1) {
                window.close();
            }
            if (window.history.length > 1 && document.referrer && document.referrer.includes(window.location.host)) {
                event.preventDefault();
                window.history.back();
                return;
            }
        }
    </script>
</body>
</html>
