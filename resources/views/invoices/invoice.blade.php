<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <title>Фактура #{{ $payment->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 14px; margin: 40px; color: #333; }
        header { border-bottom: 2px solid #4C9EEB; padding-bottom: 10px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        header h2 { margin: 0; color: #4C9EEB; }
        .company-info { font-size: 12px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table, th, td { border: 1px solid #ccc; }
        th, td { padding: 10px; text-align: left; }
        th { background-color: #f3f6fa; }
        .total { text-align: right; font-weight: bold; }
        footer { margin-top: 40px; font-size: 12px; color: #777; text-align: center; }
    </style>
</head>
<body>
    <header>
        <div>
            <h2>Моја Зграда</h2>
            <div class="company-info">
                Бул. Македонија 10, Скопје<br>
                ЕМБС: 12345678<br>
                ДДВ Број: 4030999999999
            </div>
        </div>
        <div>
            <p><strong>Фактура бр:</strong> {{ $payment->id }}</p>
            <p><strong>Датум:</strong> {{ \Carbon\Carbon::parse($payment->date)->format('d.m.Y') }}</p>
        </div>
    </header>

    <h3>Податоци за плаќање</h3>
    <table>
        <thead>
            <tr>
                <th>Опис</th>
                <th>Износ (МКД)</th>
                <th>Статус</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $payment->description }}</td>
                <td>{{ number_format($payment->amount, 2, ',', '.') }}</td>
                <td>{{ $payment->status }}</td>
            </tr>
        </tbody>
    </table>

    <p class="total">Вкупно за плаќање: {{ number_format($payment->amount, 2, ',', '.') }} МКД</p>

    <footer>
        Оваа фактура е генерирана електронски преку „Моја Зграда“ системот.<br>
        Важи без потпис и печат.
    </footer>
</body>
</html>
