@php
    $isSemesterGenap = strtolower((string) ($semester?->nama ?? '')) === 'genap';
    $tanggalRaporFormatted = $semester?->tanggal_rapor
        ? $semester->tanggal_rapor->translatedFormat('d F Y')
        : \Carbon\Carbon::now()->translatedFormat('d F Y');
    $lokasiTtd = $sekolahSetting->kepala_sekolah_ttd_lokasi ?? 'Kupang Timur';
    $waliNama = $kelasAkademik?->waliKelas?->nama ?? '....................................';
    $waliNip = $kelasAkademik?->waliKelas?->nip ?? '-';
    $ekskulList = collect($ekstrakurikulers ?? []);
    $kelompokList = $nilaiKelompok ?? [];
@endphp

<div class="rapor-sheet {{ !empty($pageBreakAfter) ? 'page-break-after' : '' }}">
    <table class="print-page-frame">
        <tbody>
            <tr>
                <td>
                    {{-- KOP SURAT RESMI SEKOLAH (DARI PENGATURAN SEKOLAH & KOP) --}}
                    <div class="kop-surat">
                        <div class="kop-header">
                            @if (!empty($sekolahSetting->logo))
                                <img src="{{ asset('storage/' . $sekolahSetting->logo) }}" alt="Logo {{ $sekolahSetting->nama_sekolah }}" class="kop-logo">
                            @endif
                            <div>
                                <div class="kop-instansi">{{ $sekolahSetting->nama_instansi }}</div>
                                <div class="kop-dinas">{{ $sekolahSetting->nama_dinas }}</div>
                                <div class="kop-sekolah">{{ $sekolahSetting->nama_sekolah }}</div>
                                <div class="kop-meta">
                                    {{ $sekolahSetting->alamat }}
                                    @if (!empty($sekolahSetting->npsn)) | NPSN: {{ $sekolahSetting->npsn }} @endif
                                    @if (!empty($sekolahSetting->akreditasi)) | Akreditasi: {{ $sekolahSetting->akreditasi }} @endif
                                </div>
                                <div class="kop-meta">
                                    Telepon: {{ $sekolahSetting->telepon ?? '-' }} | Email: {{ $sekolahSetting->email ?? '-' }} | Website: {{ $sekolahSetting->website ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rapor-main-title">LAPORAN HASIL BELAJAR (RAPOR)</div>

                    {{-- IDENTITAS PESERTA DIDIK STANDAR SMA --}}
                    <div class="identitas-wrapper">
                        <table class="identitas-table">
                            <tr>
                                <td style="width: 19%;">Nama Peserta Didik</td>
                                <td style="width: 2%;">:</td>
                                <td style="width: 41%;" class="fw-bold">{{ strtoupper($siswa->nama) }}</td>
                                <td style="width: 16%;">Kelas</td>
                                <td style="width: 2%;">:</td>
                                <td style="width: 20%;">{{ $kelasAkademik?->nama_lengkap ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td>NIS / NISN</td>
                                <td>:</td>
                                <td>{{ $siswa->nis ?? '-' }} / {{ $siswa->nisn ?? '-' }}</td>
                                <td>Fase</td>
                                <td>:</td>
                                <td>{{ $fase ?? 'E' }}</td>
                            </tr>
                            <tr>
                                <td>Sekolah</td>
                                <td>:</td>
                                <td>{{ $sekolahSetting->nama_sekolah }}</td>
                                <td>Semester</td>
                                <td>:</td>
                                <td>{{ $semesterLabel ?? ($semester?->nama ? ucfirst($semester->nama) : '-') }}</td>
                            </tr>
                            <tr>
                                <td>Alamat</td>
                                <td>:</td>
                                <td>{{ $sekolahSetting->alamat }}</td>
                                <td>Tahun Pelajaran</td>
                                <td>:</td>
                                <td>{{ $semester?->tahunAkademik?->nama ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>

            <tr>
                <td>
                    {{-- TABEL CAPAIAN NILAI MATA PELAJARAN (OPSI A - KURIKULUM MERDEKA SMA) --}}
                    <table class="rapor-table">
                        <thead>
                            <tr>
                                <th style="width: 6%;">No</th>
                                <th style="width: 34%;">Mata Pelajaran</th>
                                <th style="width: 12%;">Nilai Akhir</th>
                                <th style="width: 48%;">Capaian Kompetensi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($kelompokList as $group)
                                <tr class="group-row">
                                    <td colspan="4">{{ $group['title'] }}</td>
                                </tr>
                                @foreach ($group['items'] as $idx => $item)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>{{ $item['mata_pelajaran']->nama }}</td>
                                        <td class="text-center fw-bold">{{ $item['nilai_akhir_bulat'] ?? '-' }}</td>
                                        <td class="capaian-text">{{ $item['capaian_kompetensi'] }}</td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center" style="padding: 14px;">
                                        Belum terdapat data nilai mata pelajaran pada semester ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>

            <tr>
                <td>
                    {{-- TABEL KEGIATAN EKSTRAKURIKULER --}}
                    <div class="ekskul-section">
                        <div class="rapor-section-label">Kegiatan Ekstrakurikuler</div>
                        <table class="rapor-table">
                            <thead>
                                <tr>
                                    <th style="width: 6%;">No</th>
                                    <th style="width: 34%;">Kegiatan Ekstrakurikuler</th>
                                    <th style="width: 16%;">Predikat</th>
                                    <th style="width: 44%;">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($ekskulList as $idx => $ekskul)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>{{ $ekskul->nama_ekskul }}</td>
                                        <td class="text-center">{{ $ekskul->predikat }}</td>
                                        <td class="capaian-text">{{ $ekskul->keterangan ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="text-center">1</td>
                                        <td>-</td>
                                        <td class="text-center">-</td>
                                        <td>-</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>

            <tr>
                <td>
                    {{-- TABEL KETIDAKHADIRAN --}}
                    <div class="ketidakhadiran-section">
                        <table class="ketidakhadiran-table">
                            <thead>
                                <tr>
                                    <th colspan="2">Ketidakhadiran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="width: 65%;">Sakit</td>
                                    <td style="width: 35%;">{{ $presensi['sakit'] ?? 0 }} hari</td>
                                </tr>
                                <tr>
                                    <td>Izin</td>
                                    <td>{{ $presensi['izin'] ?? 0 }} hari</td>
                                </tr>
                                <tr>
                                    <td>Tanpa Keterangan</td>
                                    <td>{{ $presensi['alpa'] ?? 0 }} hari</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>

            <tr>
                <td>
                    {{-- CATATAN WALI KELAS --}}
                    <div class="catatan-section">
                        <div class="rapor-section-label">Catatan Wali Kelas</div>
                        <div class="bordered-box">
                            {{ $catatanWali?->catatan ?: '-' }}
                        </div>
                    </div>
                </td>
            </tr>

            @if ($isSemesterGenap || !empty($catatanWali?->status_kenaikan))
                <tr>
                    <td>
                        {{-- KEPUTUSAN KENAIKAN KELAS / KELULUSAN --}}
                        <div class="keputusan-box">
                            <div style="margin-bottom: 4px;">
                                Berdasarkan pencapaian seluruh kompetensi pada semester ganjil dan genap, peserta didik ditetapkan:
                            </div>
                            <div class="fw-bold" style="font-size: 10pt;">
                                {{ $catatanWali?->status_kenaikan ?: '........................................................' }}
                            </div>
                        </div>
                    </td>
                </tr>
            @endif

            <tr>
                <td>
                    {{-- TANDA TANGAN STANDAR RAPOR SMA --}}
                    <div class="ttd-wrapper">
                        <table class="ttd-top-table">
                            <tr>
                                <td style="padding-left: 24px;">
                                    Mengetahui,<br>
                                    Orang Tua/Wali,
                                    <div class="ttd-space"></div>
                                    ( ............................................ )
                                </td>
                                <td style="padding-left: 48px;">
                                    {{ $lokasiTtd }}, {{ $tanggalRaporFormatted }}<br>
                                    Wali Kelas,
                                    <div class="ttd-space"></div>
                                    <span class="ttd-name">{{ $waliNama }}</span><br>
                                    NIP. {{ $waliNip }}
                                </td>
                            </tr>
                        </table>

                        <div class="ttd-kepsek">
                            Mengetahui,<br>
                            Kepala {{ $sekolahSetting->nama_sekolah }},
                            <div class="ttd-space"></div>
                            <span class="ttd-name">{{ $sekolahSetting->kepala_sekolah_nama }}</span><br>
                            NIP. {{ $sekolahSetting->kepala_sekolah_nip ?? '-' }}
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td>
                    <div class="print-footer-spacer"></div>
                </td>
            </tr>
        </tfoot>
    </table>

    {{-- FOOTER UNTUK PRATINJAU LAYAR (SEBELUM PRINT) --}}
    <div class="rapor-screen-footer">
        <span>{{ $kelasAkademik?->nama_lengkap ?? '-' }} | {{ strtoupper($siswa->nama) }} | NIS: {{ $siswa->nis ?? '-' }}</span>
        <span>E-Rapor {{ $sekolahSetting->nama_sekolah }} — Semester {{ $semesterLabel ?? ($semester?->nama ? ucfirst($semester->nama) : '-') }} {{ $semester?->tahunAkademik?->nama ?? '' }}</span>
    </div>
</div>
