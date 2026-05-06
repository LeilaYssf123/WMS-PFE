<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rapport inventaire</title>

    <style>
        @page { margin: 28px 34px; }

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

        .logo { width: 82px; }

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

        .doc-meta { line-height: 1.7; }

        .badge {
            display: inline-block;
            margin-top: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: bold;
            background: #dbeafe;
            color: #1d4ed8;
        }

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

        .text-right { text-align: right; }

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

        .totals-table { width: 100%; }

        .totals-table td { padding: 4px 0; }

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

        .footer-table { width: 100%; }
    </style>
</head>

<body>

@php
    $totalExpected = 0;
    $totalCounted = 0;
    $totalVariance = 0;

    $inventoryNumber = $inventory->number ?? ('INV-' . str_pad($inventory->id, 5, '0', STR_PAD_LEFT));
@endphp

<div class="top-band"></div>

<table class="header-table">
    <tr>
        <td style="width: 110px;">
            <img src="{{ public_path('logo-etap.jpg') }}" class="logo">
        </td>

        <td>
            <div class="brand">ETAP — Entreprise Tunisienne d'Activités Pétrolières</div>
            <div class="title">Rapport inventaire</div>

            <div class="doc-meta">
                <strong>Document :</strong> {{ $number }}<br>
                <strong>Date génération :</strong> {{ $date }}<br>
                <strong>Inventaire :</strong> {{ $inventoryNumber }}
            </div>

            <span class="badge">{{ $inventory->status ?? 'Inventaire' }}</span>
        </td>

        <td style="width: 120px; text-align: right;">
            <div class="stamp">VALIDÉ</div>
        </td>
    </tr>
</table>

<div class="section-title">Informations inventaire</div>

<div class="info-box">
    <table class="info-grid">
        <tr>
            <td class="label">Numéro</td>
            <td>{{ $inventoryNumber }}</td>

            <td class="label">Type</td>
            <td>{{ $inventory->type ?? '-' }}</td>
        </tr>

        <tr>
            <td class="label">Entrepôt</td>
            <td>{{ $inventory->warehouse->name ?? '-' }}</td>

            <td class="label">Statut</td>
            <td>{{ $inventory->status ?? '-' }}</td>
        </tr>

        <tr>
            <td class="label">Date début</td>
            <td>{{ optional($inventory->start_date)->format('Y-m-d') ?? '-' }}</td>

            <td class="label">Lancé par</td>
            <td>{{ $inventory->launchedByUser->name ?? '-' }}</td>
        </tr>

        <tr>
            <td class="label">Validé par</td>
            <td>{{ $inventory->validatedByUser->name ?? '-' }}</td>

            <td class="label">Validé le</td>
            <td>{{ optional($inventory->validated_at)->format('Y-m-d H:i') ?? '-' }}</td>
        </tr>
    </table>
</div>

<div class="section-title">Détail des lignes d’inventaire</div>

<table class="items">
    <thead>
        <tr>
            <th>Article</th>
            <th>Emplacement</th>
            <th class="text-right">Qté théorique</th>
            <th class="text-right">Qté comptée</th>
            <th class="text-right">Variance</th>
        </tr>
    </thead>

    <tbody>
        @forelse($inventory->lines as $line)
            @php
                $articleName = $line->article->designation
                    ?? $line->article->name
                    ?? 'Article supprimé';

                $articleCode = $line->article->code ?? null;

                $location = $line->location->address
                    ?? $line->location->code
                    ?? $line->location->name
                    ?? '-';

                $expected = (float) ($line->expected_qty ?? 0);
                $counted = (float) ($line->counted_qty ?? 0);
                $variance = (float) ($line->variance ?? ($counted - $expected));

                $totalExpected += $expected;
                $totalCounted += $counted;
                $totalVariance += $variance;
            @endphp

            <tr>
                <td>
                    <strong>{{ $articleName }}</strong>
                    @if($articleCode)
                        <div class="article-code">Code : {{ $articleCode }}</div>
                    @endif
                </td>

                <td>{{ $location }}</td>
                <td class="text-right">{{ number_format($expected, 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format($counted, 0, ',', ' ') }}</td>
                <td class="text-right {{ $variance == 0 ? 'gap-ok' : 'gap-bad' }}">
                    {{ number_format($variance, 0, ',', ' ') }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">Aucune ligne d’inventaire disponible.</td>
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
                        <td class="text-right">{{ count($inventory->lines) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Total quantité théorique</strong></td>
                        <td class="text-right">{{ number_format($totalExpected, 0, ',', ' ') }}</td>
                    </tr>
                    <tr>
                        <td><strong>Total quantité comptée</strong></td>
                        <td class="text-right">{{ number_format($totalCounted, 0, ',', ' ') }}</td>
                    </tr>
                    <tr>
                        <td><strong>Variance totale</strong></td>
                        <td class="text-right {{ $totalVariance == 0 ? 'gap-ok' : 'gap-bad' }}">
                            {{ number_format($totalVariance, 0, ',', ' ') }}
                        </td>
                    </tr>
                </table>
            </div>
        </td>

        <td style="width: 25%; vertical-align: top;">
            <div class="signature-box">
                <div class="signature-title">Responsable inventaire</div>
                <div class="signature-line">Signature et cachet</div>
            </div>
        </td>
    </tr>
</table>

<div class="note">
    Document généré automatiquement par le système WMS ETAP. Ce rapport constitue une trace officielle du contrôle physique du stock.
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