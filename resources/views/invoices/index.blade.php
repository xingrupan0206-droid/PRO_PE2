@extends('layouts.app')

@section('title', 'Facturatieoverzicht')

@push('styles')
    <style>
        .page-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 24px; }
        .page-head p.lead { margin: 0; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 28px; }
        .stat { padding: 18px 20px; border: 1px solid #e2e8f0; border-left: 5px solid #0369a1; border-radius: 12px; background: #f8fafc; }
        .stat-outstanding { border-left-color: #ca8a04; }
        .stat-overdue { border-left-color: #dc2626; }
        .stat-paid { border-left-color: #16a34a; }
        .stat-label { margin: 0; color: #475569; font-size: .85rem; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; }
        .stat-amount { margin: 6px 0 2px; font-size: 1.5rem; font-weight: 700; color: #0f172a; }
        .stat-count { margin: 0; color: #64748b; font-size: .9rem; }
        .invoice-table tbody tr { transition: background-color .15s; }
        .invoice-table tbody tr:hover { background: #f0f9ff; }
        .invoice-number { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-weight: 700; color: #0369a1; }
        .invoice-table td.amount { font-variant-numeric: tabular-nums; font-weight: 600; }
        .result-count { color: #475569; font-weight: 600; }
        @media (max-width: 640px) {
            .search input, .search select { flex: 1 1 100%; }
            .stats { grid-template-columns: 1fr 1fr; gap: 10px; }
            .stat { padding: 14px; }
            .stat-amount { font-size: 1.2rem; }
        }
    </style>
@endpush

@section('content')
    <section class="card">
        <div class="page-head">
            <div>
                <h1>Facturatieoverzicht</h1>
                <p class="lead">Alle facturen van de praktijk. Zoek op factuurnummer of patiëntnaam en filter op betaalstatus.</p>
            </div>
        </div>

        @if ($loadError)
            <div class="alert alert-error" role="alert">{{ $loadError }}</div>
        @else
            <div class="stats" aria-label="Samenvatting facturen">
                @foreach ($summary as $summaryKey => $summaryItem)
                    <div class="stat stat-{{ $summaryKey }}">
                        <p class="stat-label">{{ $summaryItem['label'] }}</p>
                        <p class="stat-amount">€ {{ number_format($summaryItem['amount'], 2, ',', '.') }}</p>
                        <p class="stat-count">{{ $summaryItem['count'] }} {{ $summaryItem['count'] === 1 ? 'factuur' : 'facturen' }}</p>
                    </div>
                @endforeach
            </div>

            <div class="toolbar">
                <form class="search" method="GET" action="{{ route('invoices.index') }}" role="search">
                    <label class="visually-hidden" for="zoek">Zoek factuur</label>
                    <input id="zoek" name="zoek" type="search" value="{{ $search }}" placeholder="Factuurnummer of patiënt...">

                    <label class="visually-hidden" for="status">Betaalstatus</label>
                    <select id="status" name="status">
                        <option value="">Alle statussen</option>
                        @foreach ($statusLabels as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}" @selected($status === $statusValue)>{{ $statusLabel }}</option>
                        @endforeach
                    </select>

                    <button class="btn" type="submit">Zoeken</button>
                    @if ($search !== '' || $status !== '')
                        <a class="btn btn-light" href="{{ route('invoices.index') }}">Wissen</a>
                    @endif
                </form>
                <span class="result-count">{{ $invoices->total() }} {{ $invoices->total() === 1 ? 'factuur' : 'facturen' }}</span>
            </div>

            <div class="table-wrap">
                <table class="invoice-table responsive-table">
                    <thead>
                        <tr>
                            <th scope="col">Factuurnummer</th>
                            <th scope="col">Patiënt</th>
                            <th scope="col">Factuurdatum</th>
                            <th scope="col" class="amount">Bedrag</th>
                            <th scope="col">Betaalstatus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            <tr>
                                <td class="invoice-number" data-label="Factuurnummer">{{ $invoice->invoice_number }}</td>
                                <td data-label="Patiënt">{{ $invoice->patient->user->name }}</td>
                                <td data-label="Factuurdatum">{{ $invoice->invoice_date->format('d-m-Y') }}</td>
                                <td class="amount" data-label="Bedrag">€ {{ number_format((float) $invoice->total_amount, 2, ',', '.') }}</td>
                                <td data-label="Betaalstatus"><span class="badge badge-{{ $invoice->status }}">{{ $statusLabels[$invoice->status] ?? $invoice->status }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td class="empty" colspan="5">
                                    @if ($search !== '' || $status !== '')
                                        Geen facturen gevonden met deze zoekopdracht.
                                    @else
                                        Er zijn nog geen facturen.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $invoices->links('partials.pagination') }}
        @endif
    </section>
@endsection
