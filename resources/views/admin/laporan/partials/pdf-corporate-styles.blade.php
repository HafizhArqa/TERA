<style>
    @page {
        size: A4 portrait;
        margin: 11mm 12mm 12mm 12mm;
    }

    * {
        box-sizing: border-box;
    }

    html, body {
        margin: 0;
        padding: 0;
        background-color: #e2e8f0;
        color: #000000;
        font-family: 'Calibri', 'Inter', Arial, Helvetica, sans-serif;
        font-size: 9.5pt;
        line-height: 1.35;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* ── Screen-Only Floating Preview Toolbar (1 Baris Sejajar Lurus di Desktop) ── */
    .pdf-screen-toolbar {
        position: sticky;
        top: 0;
        z-index: 100;
        background-color: #00174B;
        color: #ffffff;
        padding: 10px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: nowrap;
        border-bottom: 2px solid #2563eb;
        box-shadow: 0 4px 16px rgba(0, 23, 75, 0.25);
        font-family: 'Inter', Arial, sans-serif;
        max-width: 100%;
    }

    .pdf-toolbar-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        flex: 0 1 auto;
    }

    .pdf-toolbar-brand {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }

    .pdf-toolbar-logo-bg {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background-color: #ffffff;
        padding: 3px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.24);
        flex-shrink: 0;
    }

    .pdf-toolbar-brand img {
        height: 20px;
        width: auto;
        display: block;
        object-fit: contain;
    }

    .pdf-toolbar-title {
        font-size: 12.5px;
        font-weight: 700;
        letter-spacing: 0.01em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .pdf-toolbar-sub {
        font-size: 10.5px;
        color: #bfdbfe;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .pdf-toolbar-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        flex-wrap: nowrap;
        margin-left: auto;
        flex-shrink: 0;
    }

    .pdf-toolbar-filter-form {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: nowrap;
        margin: 0;
    }

    .pdf-toolbar-select {
        height: 34px;
        padding: 0 8px;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.28);
        background-color: #0a2564;
        color: #ffffff;
        font-size: 11.5px;
        font-weight: 500;
        min-width: 0;
        max-width: 155px;
    }

    .pdf-toolbar-select option {
        background-color: #ffffff;
        color: #0f172a;
    }

    .pdf-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
        transition: opacity 0.15s ease;
        white-space: nowrap;
        flex-shrink: 0;
    }

    @media (max-width: 1220px) {
        .pdf-toolbar-brand {
            display: none;
        }
    }

    @media (max-width: 860px) {
        .pdf-screen-toolbar {
            padding: 10px 12px;
            flex-wrap: wrap;
        }
        .pdf-toolbar-actions {
            width: 100%;
            flex-wrap: wrap;
            justify-content: flex-start;
        }
        .pdf-toolbar-filter-form {
            flex-wrap: wrap;
            flex: 1 1 auto;
        }
        .pdf-toolbar-select {
            max-width: 100%;
            flex: 1 1 130px;
        }
        .pdf-sheet {
            width: 100%;
            min-height: auto;
            margin: 12px auto;
            padding: 14px;
            overflow-x: auto;
        }
    }

    .pdf-btn:hover {
        opacity: 0.9;
    }

    .pdf-btn-primary {
        background-color: #2563eb;
        color: #ffffff;
    }

    .pdf-btn-outline {
        background-color: transparent;
        color: #ffffff;
        border-color: rgba(255, 255, 255, 0.35);
    }

    /* ── A4 Paper Sheet ── */
    .pdf-sheet {
        width: 210mm;
        min-height: 297mm;
        margin: 22px auto 34px;
        background-color: #ffffff;
        padding: 12mm 13mm 12mm 13mm;
        box-shadow: 0 14px 36px rgba(15, 23, 42, 0.18);
        position: relative;
        display: flex;
        flex-direction: column;
    }

    .pdf-sheet + .pdf-sheet {
        page-break-before: always;
        break-before: page;
    }

    /* ── Official Top-Left UTEL / TERA Controlled Copy Stamp ── */
    .utel-top-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        margin-bottom: 10px;
        gap: 12px;
    }

    .utel-stamp-box {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 1.2px solid #df9a9a;
        padding: 4px 10px 4px 6px;
        background-color: #ffffff;
    }

    .utel-stamp-utel-img {
        height: 22px;
        width: auto;
        display: block;
        object-fit: contain;
    }

    .utel-stamp-text {
        font-size: 7.5pt;
        font-weight: 600;
        letter-spacing: 0.08em;
        color: #c27c7c;
        text-transform: uppercase;
        padding-left: 2px;
    }

    .utel-right-brand {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-align: right;
    }

    .utel-right-brand img {
        height: 24px;
        width: auto;
        display: block;
    }

    .utel-right-brand-text {
        line-height: 1.15;
    }

    .utel-right-brand-title {
        font-size: 9.5pt;
        font-weight: 800;
        color: #00174B;
        letter-spacing: 0.04em;
    }

    .utel-right-brand-sub {
        font-size: 7.2pt;
        color: #475569;
        font-weight: 600;
    }

    /* ── Document Title Block ── */
    .utel-doc-title-wrap {
        text-align: center;
        margin: 4px 0 12px;
    }

    .utel-doc-kicker {
        font-size: 8.5pt;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #1e293b;
        margin-bottom: 2px;
    }

    .utel-doc-title {
        font-size: 13pt;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #000000;
        margin: 0;
    }

    .utel-doc-subtitle {
        font-size: 8.5pt;
        font-weight: 600;
        color: #334155;
        margin-top: 2px;
    }

    /* ── Metadata Key-Value Header (Exact Image 4 Style) ── */
    .utel-meta-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
        font-size: 8.8pt;
    }

    .utel-meta-table td {
        padding: 2px 4px;
        vertical-align: top;
    }

    .utel-meta-label {
        width: 175px;
        font-weight: 700;
        text-transform: uppercase;
        color: #000000;
    }

    .utel-meta-colon {
        width: 12px;
        text-align: center;
        font-weight: 700;
    }

    .utel-meta-value {
        font-weight: 600;
        color: #000000;
    }

    /* ── Main Corporate Grid Tables (Exact Image 1, 4, 5 Style) ── */
    .utel-grid-table {
        width: 100%;
        border-collapse: collapse;
        border: 1.5px solid #000000;
        font-size: 8.5pt;
        color: #000000;
        margin-bottom: 0;
    }

    .utel-grid-table th,
    .utel-grid-table td {
        border: 1px solid #000000;
        padding: 4px 6px;
        vertical-align: middle;
    }

    .utel-grid-table thead th {
        font-weight: 700;
        text-transform: uppercase;
        text-align: center;
        background-color: #ffffff;
        color: #000000;
        font-size: 8.2pt;
        line-height: 1.25;
        padding: 5px 6px;
    }

    .utel-subhead-row th {
        font-size: 7.8pt !important;
        font-weight: 700 !important;
        text-transform: none !important;
        padding: 2.5px 5px !important;
        background-color: #f8fafc !important;
    }

    .utel-info-strip td {
        font-weight: 600;
        font-size: 8.4pt;
        padding: 3.5px 7px;
    }

    .utel-num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .utel-center {
        text-align: center;
    }

    .utel-bold {
        font-weight: 700;
    }

    .utel-muted {
        color: #475569;
        font-size: 7.7pt;
    }

    .utel-total-row td {
        font-weight: 700;
        font-size: 8.6pt;
        padding: 4.5px 7px;
        border-top: 1.4px solid #000000;
    }

    .utel-empty-row td {
        height: 18px;
    }

    /* ── Framed Bottom Remarks + Reported By Contractor Box (Exact Image 4) ── */
    .utel-sign-table {
        width: 100%;
        border-collapse: collapse;
        border-left: 1.5px solid #000000;
        border-right: 1.5px solid #000000;
        border-bottom: 1.5px solid #000000;
        font-size: 8.3pt;
    }

    .utel-sign-table td {
        border: 1px solid #000000;
        padding: 5px 7px;
        vertical-align: top;
    }

    .utel-sign-space {
        height: 56px;
        vertical-align: bottom !important;
    }

    /* ── Bottom Page Footer + Initial Box (Exact Image 3 & 5) ── */
    .utel-doc-footer {
        margin-top: auto;
        padding-top: 14px;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        font-size: 7.8pt;
        color: #1e293b;
    }

    .utel-initial-wrap {
        text-align: left;
    }

    .utel-initial-label {
        font-size: 7.4pt;
        font-weight: 600;
        margin-bottom: 2px;
    }

    .utel-initial-box {
        border-collapse: collapse;
        border: 1px solid #000000;
        font-size: 7.4pt;
    }

    .utel-initial-box th,
    .utel-initial-box td {
        border: 1px solid #000000;
        width: 72px;
        text-align: center;
        padding: 2px 4px;
    }

    .utel-initial-box td {
        height: 22px;
    }

    .utel-section-gap {
        margin-top: 14px;
    }

    .utel-section-label {
        font-size: 9pt;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin: 0 0 5px;
        color: #000000;
    }

    .utel-idr-cell {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 6px;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    /* ── Responsive Screen Preview for Mobile & Tablet (Print A4 tetap 100% utuh) ── */
    @media screen and (max-width: 860px) {
        .pdf-screen-toolbar {
            flex-direction: column;
            align-items: stretch;
            padding: 12px 14px;
            gap: 10px;
        }

        .pdf-toolbar-brand {
            width: 100%;
        }

        .pdf-toolbar-actions {
            width: 100%;
            gap: 8px;
        }

        .pdf-toolbar-select {
            min-width: 0;
            width: 100%;
            flex: 1 1 100%;
        }

        .pdf-btn {
            flex: 1 1 auto;
            justify-content: center;
            text-align: center;
            padding: 0 10px;
            font-size: 12px;
        }

        .pdf-sheet {
            width: calc(100% - 16px);
            max-width: 210mm;
            min-height: auto;
            margin: 12px auto 22px;
            padding: 14px 12px;
            border-radius: 8px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .utel-top-row {
            flex-wrap: wrap;
            gap: 8px;
        }

        .utel-doc-footer {
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-start;
        }
    }

    @media screen and (max-width: 640px) {
        .pdf-sheet {
            font-size: 8.5pt;
            padding: 12px 10px;
        }

        .pdf-sheet table {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .pdf-sheet .utel-initial-box {
            display: table;
            width: auto;
        }

        .utel-idr-cell {
            gap: 4px;
            font-size: 8pt;
        }
    }

    @media print {
        html, body {
            background-color: #ffffff !important;
        }
        .pdf-screen-toolbar {
            display: none !important;
        }
        .pdf-sheet {
            width: 100% !important;
            min-height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            overflow: visible !important;
        }
        .pdf-sheet table {
            display: table !important;
            overflow: visible !important;
        }
        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
    }
</style>

