<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bon de réception</title>

    <style>
        @page {
            margin: 28px 34px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 0;
        }

        .top-band {
            height: 8px;
            background: #005baa;
            margin-bottom: 18px;
        }

        .header-table {
            width: 100%;
            border-bottom: 3px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }

        .logo {
            width: 82px;
        }

        .brand {
            color: #005baa;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .title {
            font-size: 25px;
            font-weight: bold;
            margin: 7px 0 10px;
        }

        .doc-meta {
            line-height: 1.7;
        }

        .badge {
            display: inline-block;
            margin-top: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: bold;
            background: #e5e7eb;
        }

        .badge.completed { background: #dcfce7; color: #166534; }
        .badge.partial { background: #fef3c7; color: #92400e; }
        .badge.planned { background: #dbeafe; color: #1d4ed8; }
        .badge.cancelled { background: #fee2e2; color: #991b1b; }
        .badge.in_progress { background: #e0f2fe; color: #0369a1; }
        .badge.at_quay { background: #ede9fe; color: #6d28d9; }

        .stamp {
            border: 2px solid #16a34a;
            color: #16a34a;
            padding: 9px 10px;
            font-weight: bold;
            font-size: 15px;
            text-align: center;
            width: 95px;
        }

        .section-title {
            font-size: 14px;
            font-weight: bold;
            margin: 14px 0 8px;
        }

        .info-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            padding: 12px;
            margin-bottom: 14px;
        }

        .info-grid {
            width: 100%;
            border-collapse: collapse;
        }

        .info-grid td {
            padding: 5px 0;
            vertical-align: top;
        }

        .label {
            color: #64748b;
            font-weight: bold;
            width: 125px;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        table.items th {
            background: #0f172a;
            color: white;
            padding: 8px;
            font-size: 10px;
            text-align: left;
        }

        table.items td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
        }

        table.items tr:nth-child(even) td {
            background: #f8fafc;
        }

        .article-code {
            color: #64748b;
            font-size: 9px;
            margin-top: 2px;
        }

        .text-right {
            text-align: right;
        }

        .gap-ok {
            color: #166534;
            font-weight: bold;
        }

        .gap-bad {
            color: #991b1b;
            font-weight: bold;
        }

        .bottom-table {
            width: 100%;
            margin-top: 16px;
            border-collapse: collapse;
        }

        .totals-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px;
            background: #ffffff;
        }

        .totals-table {
            width: 100%;
        }

        .totals-table td {
            padding: 4px 0;
        }

        .qr-box {
            border: 1px dashed #94a3b8;
            padding: 10px;
            text-align: center;
            color: #64748b;
            font-size: 9px;
            width: 120px;
        }

        .qr-mini {
            width: 55px;
            height: 55px;
            border: 5px solid #0f172a;
            margin: 0 auto 6px;
        }

        .signature-box {
            text-align: center;
            width: 230px;
            padding-top: 20px;
        }

        .signature-title {
            font-weight: bold;
            margin-bottom: 38px;
        }

        .signature-line {
            border-top: 1px solid #111827;
            padding-top: 6px;
            color: #64748b;
            font-size: 10px;
        }

        .note {
            margin-top: 16px;
            font-size: 9px;
            color: #64748b;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
        }

        .footer {
            margin-top: 10px;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
            font-size: 9px;
            color: #64748b;
        }

        .footer-table {
            width: 100%;
        }
    </style>
</head>

<body>

@php
    $status = $reception->status instanceof \App\Enums\ReceptionStatus
        ? $reception->status->value
        : (string) $reception->status;

    $statusClass = strtolower($status);

    $totalExpected = 0;
    $totalReceived = 0;
    $totalAccepted = 0;
    $totalDifference = 0;

    $receptionNumber = $reception->number ?? ('REC-' . str_pad($reception->id, 5, '0', STR_PAD_LEFT));
@endphp

<div class="top-band"></div>

<table class="header-table">
    <tr>
        <td style="width: 110px;">
            <img src="{{ public_path('logo-etap.jpg') }}" class="logo">
        </td>

        <td>
            <div class="brand">ETAP — Entreprise Tunisienne d'Activités Pétrolières</div>
            <div class="title">Bon de réception</div>

            <div class="doc-meta">
                <strong>Document :</strong> {{ $number }}<br>
                <strong>Date génération :</strong> {{ $date }}<br>
                <strong>Réception :</strong> {{ $receptionNumber }}
            </div>

            <span class="badge {{ $statusClass }}">{{ $status }}</span>
        </td>

        <td style="width: 120px; text-align: right;">
            <div class="stamp">VALIDÉ</div>
        </td>
    </tr>
</table>

<div class="section-title">Informations réception</div>

<div class="info-box">
    <table class="info-grid">
        <tr>
            <td class="label">Fournisseur</td>
            <td>{{ $reception->supplier->name ?? '-' }}</td>

            <td class="label">Camion</td>
            <td>{{ $reception->truck_plate ?? '-' }}</td>
        </tr>

        <tr>
            <td class="label">Date prévue</td>
            <td>{{ optional($reception->expected_date)->format('Y-m-d') ?? '-' }}</td>

            <td class="label">Date arrivée</td>
            <td>{{ optional($reception->arrival_date)->format('Y-m-d') ?? '-' }}</td>
        </tr>

        <tr>
            <td class="label">Quai</td>
            <td>{{ $reception->quay->name ?? $reception->quay->code ?? $reception->quay_location_id ?? '-' }}</td>

            <td class="label">Créé par</td>
            <td>{{ $reception->creator->name ?? '-' }}</td>
        </tr>
    </table>
</div>

<div class="section-title">Détail des articles reçus</div>

<table class="items">
    <thead>
        <tr>
            <th>Article</th>
            <th class="text-right">Qté prévue</th>
            <th class="text-right">Qté reçue</th>
            <th class="text-right">Qté acceptée</th>
            <th class="text-right">Écart</th>
        </tr>
    </thead>

    <tbody>
        @forelse($reception->lines as $line)
            @php
                $articleName = $line->article->designation
                    ?? $line->article->name
                    ?? 'Article supprimé';

                $articleCode = $line->article->code ?? null;

                $expected = (float) ($line->expected_qty ?? 0);
                $received = (float) ($line->received_qty ?? 0);
                $accepted = (float) ($line->accepted_qty ?? 0);
                $difference = (float) ($line->difference ?? 0);

                $totalExpected += $expected;
                $totalReceived += $received;
                $totalAccepted += $accepted;
                $totalDifference += $difference;
            @endphp

            <tr>
                <td>
                    <strong>{{ $articleName }}</strong>
                    @if($articleCode)
                        <div class="article-code">Code : {{ $articleCode }}</div>
                    @endif
                </td>

                <td class="text-right">{{ number_format($expected, 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format($received, 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format($accepted, 0, ',', ' ') }}</td>
                <td class="text-right {{ $difference > 0 ? 'gap-bad' : 'gap-ok' }}">
                    {{ number_format($difference, 0, ',', ' ') }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">Aucune ligne de réception disponible.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<table class="bottom-table">
    <tr>
        <td style="width: 58%; vertical-align: top;">
            <div class="totals-box">
                <table class="totals-table">
                    <tr>
                        <td><strong>Total lignes</strong></td>
                        <td class="text-right">{{ count($reception->lines) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Total quantité prévue</strong></td>
                        <td class="text-right">{{ number_format($totalExpected, 0, ',', ' ') }}</td>
                    </tr>
                    <tr>
                        <td><strong>Total quantité reçue</strong></td>
                        <td class="text-right">{{ number_format($totalReceived, 0, ',', ' ') }}</td>
                    </tr>
                    <tr>
                        <td><strong>Total quantité acceptée</strong></td>
                        <td class="text-right">{{ number_format($totalAccepted, 0, ',', ' ') }}</td>
                    </tr>
                    <tr>
                        <td><strong>Écart total</strong></td>
                        <td class="text-right {{ $totalDifference > 0 ? 'gap-bad' : 'gap-ok' }}">
                            {{ number_format($totalDifference, 0, ',', ' ') }}
                        </td>
                    </tr>
                </table>
            </div>
        </td>

       

        <td style="width: 25%; vertical-align: top;">
            <div class="signature-box">
                <div class="signature-title">Responsable réception</div>
                <div class="signature-line">Signature et cachet</div>
            </div>
        </td>
    </tr>
</table>

<div class="note">
    Document généré automatiquement par le système WMS ETAP. Ce bon de réception constitue une trace officielle du flux inbound fournisseur.
</div>

<div class="footer">
    <table class="footer-table">
        <tr>
            <td>ETAP — Entreprise Tunisienne d'Activités Pétrolières</td>
            <td style="text-align: right;">{{ $number }} — Généré le {{ $date }}</td>
        </tr>
    </table>
</div>

</body>
</html>