@extends('voyager::master')

@section('page_title', 'QR Code Report')

@section('css')
    <style>
        .qr-report-wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px 20px;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .qr-report-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1a1a2e;
            margin-bottom: 8px;
            letter-spacing: -0.02em;
            display: none;
        }

        .qr-report-meta {
            font-size: 0.875rem;
            color: #64748b;
            margin-bottom: 24px;
            display: none;
        }

        .btn-print {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 0px 15px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 1px 3px rgba(37, 99, 235, 0.3);
        }

        .btn-print:hover {
            background: #1d4ed8;
            color: #fff;
        }

        /* Company cards */
        .qr-company-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .qr-company-card:last-child {
            margin-bottom: 0;
        }

        .qr-company-card-header {
            background: linear-gradient(135deg, #334155 0%, #1e293b 100%);
            color: #fff;
            padding: 16px 20px;
            font-weight: 600;
            font-size: 1.125rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        .qr-company-card-header .company-name {
            letter-spacing: -0.01em;
        }

        .qr-company-card-header .badge-count {
            background: rgba(255, 255, 255, 0.25);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8125rem;
            font-weight: 500;
        }

        .qr-company-card-body {
            padding: 0;
        }

        .qr-report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9375rem;
        }

        .qr-report-table thead {
            background: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
        }

        .qr-report-table th {
            text-align: left;
            padding: 12px 16px;
            font-weight: 600;
            color: #334155;
        }

        .qr-report-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            color: #475569;
        }

        .qr-report-table tbody tr:last-child td {
            border-bottom: none;
        }

        .qr-report-table tbody tr:hover {
            background: #f8fafc;
        }

        .qr-report-table .col-id {
            width: 12%;
            min-width: 90px;
        }

        .qr-report-table .col-link {
            word-break: break-all;
        }

        .qr-report-table .col-date {
            width: 18%;
            min-width: 140px;
            white-space: nowrap;
        }

        .qr-report-table .link-cell a {
            color: #2563eb;
            text-decoration: none;
        }

        .qr-report-table .link-cell a:hover {
            text-decoration: underline;
        }

        .link-cell .link-cell-print-only {
            display: none;
            /* shown only when printing */
        }

        .qr-report-empty {
            text-align: center;
            padding: 48px 24px;
            color: #64748b;
            font-size: 1rem;
        }

        /* Print styles */
        @media print {
            body * {
                visibility: hidden;
            }

            .qr-report-print-area,
            .qr-report-print-area * {
                visibility: visible;
            }

            .qr-report-print-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 0;
                margin: 0;
                background: #fff;
            }

            .btn-print {
                display: none !important;
            }

            .qr-company-card {
                break-inside: avoid;
                page-break-inside: avoid;
                border: 1px solid #d1d5db;
                box-shadow: none;
                margin-bottom: 20px;
            }

            .qr-company-card-header {
                background: #374151 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .qr-company-card-header .company-name,
            .qr-company-card-header .badge-count {
                color: #fff !important;
            }

            .qr-report-table th,
            .qr-report-table td {
                border: 1px solid #e5e7eb;
            }

            .qr-report-table thead {
                background: #f3f4f6 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* On print: hide the link, show only plain text (no URL) */
            .qr-report-print-area .link-cell .link-cell-link {
                display: none !important;
            }

            .qr-report-print-area .link-cell .link-cell-print-only {
                display: inline !important;
            }

            .qr-report-title, .qr-report-meta {
                display: block;
            }
        }
    </style>
@endsection

@section('page_header')
    <div class="row" style="padding-bottom: 0;margin-bottom: 0;">
        <div class="col-md-12">
            <p class="page-title">
                <i class="voyager-list"></i> QR Code Report
                {{-- <div class="qr-report-actions no-print"> --}}
                    <button type="button" class="btn-print" onclick="window.print();">
                        <i class="voyager-print"></i> Print
                    </button>
                {{-- </div> --}}
            </p>
        </div>
    </div>
@endsection

@section('content')
    <div class="container-fluid qr-report-print-area">
        <div class="qr-report-wrap">
            <h1 class="qr-report-title">QR Code Report</h1>
            <p class="qr-report-meta">Generated on {{ now()->format('F j, Y \a\t g:i A') }}</p>

            {{-- <div class="qr-report-actions no-print">
                <button type="button" class="btn-print" onclick="window.print();">
                    <i class="voyager-print"></i> Print
                </button>
            </div> --}}

            @if ($grouped->isEmpty())
                <div class="qr-company-card">
                    <div class="qr-report-empty">No QR code records found.</div>
                </div>
            @else
                @foreach ($grouped as $customerId => $rows)
                    <div class="qr-company-card">
                        <div class="qr-company-card-header">
                            <span class="company-name">{{ $rows->first()->customer->company_name }}</span>
                            <span class="badge-count">{{ $rows->count() }}
                                {{ $rows->count() === 1 ? 'Record' : 'Records' }}</span>
                        </div>
                        <div class="qr-company-card-body">
                            <table class="qr-report-table">
                                <thead>
                                    <tr>
                                        <th class="col-link">QR Link</th>
                                        <th class="col-date">Created At</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr>
                                            <td class="link-cell">
                                                <a href="https://dqr.verisys.us/{{ $row->customer_id }}/{{ $row->qr_link }}"
                                                    target="_blank" rel="noopener"
                                                    class="link-cell-link">{{ $row->qr_link ?? '——' }}</a>
                                                <span class="link-cell-print-only">{{ $row->qr_link ?? '——' }}</span>
                                            </td>
                                            <td>{{ $row->created_at ? $row->created_at->format('m-d-Y') : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endsection
