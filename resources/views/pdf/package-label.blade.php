<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">

<style>

    @page {
        margin: 20px;
    }

    body {
        font-family: DejaVu Sans, sans-serif;
        color: #0f172a;
        margin: 0;
    }

    .label {
        border: 2px solid #0f172a;
        border-radius: 12px;
        padding: 18px;
        width: 430px;
        background: #ffffff;
    }

    .top-band {
        height: 8px;
        background: #005baa;
        margin: -18px -18px 16px -18px;
        border-radius: 10px 10px 0 0;
    }

    .header-table {
        width: 100%;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 10px;
        margin-bottom: 18px;
    }

    .logo {
        width: 65px;
    }

    .brand {
        color: #005baa;
        font-size: 10px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .title {
        font-size: 22px;
        font-weight: bold;
        margin-top: 4px;
    }

    .package-number {
        margin-top: 8px;
        display: inline-block;
        background: #dbeafe;
        color: #1d4ed8;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: bold;
    }

    .section {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #f8fafc;
        padding: 12px;
        margin-top: 14px;
    }

    .row {
        margin-bottom: 10px;
        font-size: 13px;
    }

    .row:last-child {
        margin-bottom: 0;
    }

    .label-title {
        font-weight: bold;
        color: #64748b;
        display: inline-block;
        width: 120px;
    }

    .value {
        font-weight: bold;
        color: #111827;
    }

    .big-number {
        font-size: 20px;
        color: #005baa;
    }

    .qr-box {
        margin-top: 18px;
        border: 1px dashed #94a3b8;
        border-radius: 10px;
        padding: 14px;
        text-align: center;
        background: #ffffff;
    }

    .qr-title {
        font-size: 11px;
        color: #64748b;
        margin-bottom: 10px;
        font-weight: bold;
    }

    .footer {
        margin-top: 14px;
        border-top: 1px solid #e5e7eb;
        padding-top: 8px;
        text-align: center;
        font-size: 10px;
        color: #64748b;
    }

</style>
</head>

<body>

<div class="label">

    <div class="top-band"></div>

    <table class="header-table">
        <tr>
            <td style="width: 75px;">
                <img src="{{ public_path('logo-etap.jpg') }}" class="logo">
            </td>

            <td>
                <div class="brand">
                    ETAP — Entreprise Tunisienne d'Activités Pétrolières
                </div>

                <div class="title">
                    Package Label
                </div>

                <div class="package-number">
                    {{ $package->number }}
                </div>
            </td>
        </tr>
    </table>

    <div class="section">

        <div class="row">
            <span class="label-title">Colis :</span>
            <span class="value big-number">
                {{ $package->number }}
            </span>
        </div>

        <div class="row">
            <span class="label-title">Commande :</span>
            <span class="value">
                {{ $package->customer_order_id }}
            </span>
        </div>

        <div class="row">
            <span class="label-title">Poids :</span>
            <span class="value">
                {{ $package->weightKg ?? 0 }} kg
            </span>
        </div>

        <div class="row">
            <span class="label-title">Volume :</span>
            <span class="value">
                {{ $package->volumeM3 ?? 0 }} m³
            </span>
        </div>

        <div class="row">
            <span class="label-title">Date :</span>
            <span class="value">
                {{ $date }}
            </span>
        </div>

    </div>

    <div class="qr-box">

        <div class="qr-title">
            Scanner pour accéder à la commande
        </div>

        <img
            src="data:image/svg+xml;base64,{{ $qr }}"
            width="130"
        >

    </div>

    <div class="footer">
        WMS ETAP — Identification logistique colis
    </div>

</div>

</body>
</html>