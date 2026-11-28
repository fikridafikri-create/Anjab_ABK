<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dokumen Uraian Tugas') - SI ANJAB & ABK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #000000;
            background-color: #f1f5f9;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .print-table {
            width: 100%;
            border-collapse: collapse;
            border: 0.5pt solid #000000;
            font-size: 9.5pt;
        }

        .print-table th, .print-table td {
            border: 0.5pt solid #000000;
            padding: 4.5px 6px;
            vertical-align: top;
            line-height: 1.35;
        }

        .print-table thead {
            display: table-header-group;
            background-color: #f1f5f9 !important;
            font-weight: bold;
        }

        .print-table tr {
            page-break-inside: avoid;
        }

        .break-inside-avoid {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .section-header {
            font-weight: bold;
            font-size: 10.5pt;
            margin-top: 14px;
            margin-bottom: 4px;
            page-break-after: avoid;
            break-after: avoid;
            text-transform: uppercase;
        }

        @media print {
            body {
                background-color: #ffffff !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .print-sheet {
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                border: none !important;
                background: transparent !important;
                width: 100% !important;
                min-height: auto !important;
            }
        }

        @media screen {
            .print-sheet {
                width: 210mm;
                min-height: 297mm;
                margin: 20px auto 40px auto;
                padding: 20mm 15mm;
                background: #ffffff;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
                border-radius: 4px;
            }
        }
    </style>
</head>
<body class="antialiased text-slate-900">
    @yield('content')
</body>
</html>

