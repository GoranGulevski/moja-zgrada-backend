<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <title>Фактура #{{ $invoiceNumber }}</title>
    <style>
        @page { margin: 40px 40px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 13px;
            color: #222;
        }

        .header, .footer {
            width: 100%;
            text-align: center;
            position: fixed;
            left: 0;
            right: 0;
        }

        .header {
            top: -20px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 10px;
        }

        .footer {
            bottom: -25px;
            font-size: 11px;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 6px;
        }

        .invoice-box {
            margin-top: 60px;
            width: 100%;
            line-height: 1.5;
        }

        .title {
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            color: #2563eb;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 8px 10px;
            text-align: left;
        }

        th {
            background-color: #f3f4f6;
            font-weight: bold;
        }

        .totals {
            margin-top: 20px;
            width: 100%;
        }

        .totals td {
            border: none;
            padding: 4px 8px;
        }

        .totals .label {
            text-align: right;
            font-weight: bold;
            width: 80%;
        }

        .totals .value {
            text-align: right;
            width: 20%;
        }

        .paid {
            color: #16a34a;
            font-weight: bold;
        }

        .unpaid {
            color: #dc2626;
            font-weight: bold;
        }

        .info-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 10px 15px;
            margin-top: 15px;
        }

        .signature {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
        }

        .signature div {
            width: 45%;
            text-align: center;
            border-top: 1px solid #888;
            padding-top: 5px;
            font-size: 12px;
            color: #555;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <strong>Моја Зграда</strong> · Електронски систем за домување
    </div>

    <!-- Content -->
    <div class="invoice-box">
        <div class="title">Фактура #{{ $invoiceNumber }}</div>

        <table>
            <tr>
                <th>Информации за фактурата</th>
                <th>Вредности</th>
            </tr>
            <tr>
                <td><strong>Корисник</strong></td>
                <td>{{ $payment->user->name ?? '—' }}</td>
            </tr>
            <tr>
                <td><strong>Стан / Површина</strong></td>
                <td>
                    {{ $payment->apartment->number ?? '—' }}  
                    ({{ $payment->apartment->area ?? '—' }} m²)
                </td>
            </tr>
            <tr>
                <td><strong>Месец</strong></td>
                <td>{{ $payment->month ?? '—' }}</td>
            </tr>
            <tr>
                <td><strong>Тип</strong></td>
                <td>{{ \App\Models\Payment::TYPES[$payment->type] ?? ucfirst($payment->type) }}</td>
            </tr>
            <tr>
                <td><strong>Издадено на</strong></td>
                <td>{{ optional($payment->issued_at)->format('d.m.Y') ?? '—' }}</td>
            </tr>
            <tr>
                <td><strong>Платено на</strong></td>
                <td>{{ optional($payment->paid_at)->format('d.m.Y') ?? '—' }}</td>
            </tr>
        </table>

        <!-- Description -->
        @if(!empty($payment->description))
            <div class="info-box">
                <strong>Опис:</strong><br>
                {{ $payment->description }}
            </div>
        @endif

        <!-- Totals -->
        <table class="totals">
            <tr>
                <td class="label">Основна сума:</td>
                <td class="value">{{ number_format($payment->base_amount, 2) }} МКД</td>
            </tr>
            <tr>
                <td class="label">Цена по m²:</td>
                <td class="value">{{ number_format($payment->price_per_m2, 2) }} МКД</td>
            </tr>
            <tr>
                <td class="label">Вкупно за плаќање:</td>
                <td class="value"><strong>{{ number_format($payment->total_amount, 2) }} МКД</strong></td>
            </tr>
            <tr>
                <td class="label">Статус:</td>
                <td class="value {{ $payment->status === 'paid' ? 'paid' : 'unpaid' }}">
                    {{ ucfirst($payment->status) }}
                </td>
            </tr>
        </table>

        <!-- Signature -->
        <div class="signature">
            <div>Издал: Администратор</div>
            <div>Примил: {{ $payment->user->name ?? '—' }}</div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        © {{ date('Y') }} Моја Зграда · Сите права се задржани.
    </div>
</body>
</html>
