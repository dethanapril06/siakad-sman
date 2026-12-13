<style>
    @page {
        size: A4 portrait;
        margin: 14mm 15mm 14mm 15mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        background-color: #eef0f5;
        margin: 0;
        padding: 20px;
        color: #000;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10pt;
        line-height: 1.4;
    }

    .no-print-bar {
        max-width: 210mm;
        margin: 0 auto 18px auto;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        background: #fff;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        font-family: 'Public Sans', Arial, sans-serif;
    }

    .btn-print {
        background: #696cff;
        color: #fff;
        border: none;
        padding: 8px 18px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        font-size: 9.5pt;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
    }

    .btn-print:hover {
        background: #5f61e6;
    }

    .btn-back {
        background: #e7e7ff;
        color: #696cff;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        font-size: 9.5pt;
        text-decoration: none;
    }

    .rapor-sheet {
        width: 210mm;
        min-height: 297mm;
        margin: 0 auto 24px auto;
        background: #fff;
        padding: 15mm 16mm;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.09);
        position: relative;
        display: flex;
        flex-direction: column;
    }

    .print-page-frame {
        width: 100%;
        border-collapse: collapse;
        border: none;
    }

    .print-page-frame > tbody > tr > td,
    .print-page-frame > tfoot > tr > td {
        border: none;
        padding: 0;
        vertical-align: top;
    }

    .print-footer-spacer {
        display: none;
    }

    .print-running-footer {
        display: none;
    }

    .rapor-screen-footer {
        margin-top: auto;
        padding-top: 8px;
        border-top: 1px solid #888;
        font-size: 8pt;
        color: #333;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .kop-surat {
        border-bottom: 3px double #000;
        padding-bottom: 10px;
        margin-bottom: 14px;
        text-align: center;
    }

    .kop-header {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
    }

    .kop-logo {
        height: 64px;
        width: auto;
        object-fit: contain;
    }

    .kop-instansi,
    .kop-dinas {
        font-size: 11pt;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        line-height: 1.25;
    }

    .kop-sekolah {
        font-size: 14.5pt;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        margin: 2px 0 4px 0;
        line-height: 1.2;
    }

    .kop-meta {
        font-size: 8.3pt;
        color: #222;
        line-height: 1.35;
    }

    .rapor-main-title {
        text-align: center;
        font-size: 11.5pt;
        font-weight: 700;
        text-transform: uppercase;
        text-decoration: underline;
        letter-spacing: 0.4px;
        margin: 0 0 12px 0;
    }

    .identitas-wrapper {
        border-bottom: 1.5px solid #000;
        padding-bottom: 10px;
        margin-bottom: 14px;
    }

    .identitas-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 9.5pt;
    }

    .identitas-table td {
        padding: 2.5px 4px;
        vertical-align: top;
    }

    .rapor-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 14px;
        font-size: 9.2pt;
    }

    .rapor-table thead {
        display: table-header-group;
    }

    .rapor-table tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .rapor-table th,
    .rapor-table td {
        border: 1px solid #000;
        padding: 5px 7px;
        vertical-align: middle;
    }

    .rapor-table thead th {
        background-color: #efefef;
        font-weight: 700;
        text-align: center;
    }

    .rapor-table .group-row td {
        background-color: #f7f7f7;
        font-weight: 700;
        padding: 5px 8px;
    }

    .rapor-section-label {
        font-size: 9.8pt;
        font-weight: 700;
        margin: 12px 0 5px 0;
    }

    .capaian-text {
        font-size: 8.7pt;
        line-height: 1.38;
        text-align: left;
    }

    .ketidakhadiran-table {
        width: 52%;
        min-width: 280px;
        border-collapse: collapse;
        margin-bottom: 14px;
        font-size: 9.2pt;
    }

    .ketidakhadiran-table th,
    .ketidakhadiran-table td {
        border: 1px solid #000;
        padding: 5px 8px;
    }

    .ketidakhadiran-table th {
        background-color: #efefef;
        text-align: left;
        font-weight: 700;
    }

    .bordered-box {
        border: 1px solid #000;
        padding: 8px 11px;
        min-height: 46px;
        font-size: 9.2pt;
        margin-bottom: 14px;
    }

    .ekskul-section,
    .ketidakhadiran-section,
    .catatan-section,
    .keputusan-box,
    .ttd-wrapper {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .keputusan-box {
        border: 1px solid #000;
        padding: 9px 12px;
        font-size: 9.3pt;
        margin-bottom: 16px;
    }

    .ttd-wrapper {
        margin-top: 18px;
        margin-bottom: 10px;
    }

    .ttd-top-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 9.5pt;
    }

    .ttd-top-table td {
        width: 50%;
        vertical-align: top;
        padding: 0 8px;
    }

    .ttd-kepsek {
        margin-top: 14px;
        text-align: center;
        font-size: 9.5pt;
    }

    .ttd-space {
        height: 58px;
    }

    .ttd-name {
        font-weight: 700;
        text-decoration: underline;
    }

    .text-center {
        text-align: center;
    }

    .fw-bold {
        font-weight: 700;
    }

    @media print {
        body {
            background: #fff;
            padding: 0;
        }

        .no-print-bar,
        .rapor-screen-footer {
            display: none !important;
        }

        .rapor-sheet {
            display: block;
            width: 100%;
            min-height: 0;
            margin: 0;
            padding: 0;
            box-shadow: none;
        }

        .rapor-sheet.page-break-after {
            page-break-after: always;
            break-after: page;
        }

        .print-page-frame > tfoot {
            display: table-footer-group;
        }

        .print-footer-spacer {
            display: block;
            height: 12mm;
        }

        .print-running-footer {
            display: flex !important;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 8.5mm;
            padding-top: 1.5mm;
            border-top: 1px solid #666;
            background-color: #fff;
            font-size: 8pt;
            color: #222;
            z-index: 1000;
        }

        .rapor-table thead th,
        .rapor-table .group-row td,
        .ketidakhadiran-table th {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
