<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kunci Jawaban - {{ $bankSoal->judul }} - Paket {{ $paket->kode }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c1714; }
        h1 { font-size: 15px; margin: 0 0 4px 0; }
        .meta { font-size: 10px; color: #555; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #888; padding: 6px 10px; text-align: center; }
        th { background: #f3efe9; }
    </style>
</head>
<body>
    <h1>KUNCI JAWABAN — {{ $bankSoal->judul }} (PAKET {{ $paket->kode }})</h1>
    <div class="meta">
        Mata Pelajaran: {{ $bankSoal->mata_pelajaran ?: 'Umum' }} &middot;
        Kurikulum: {{ $bankSoal->kurikulum ?: 'Merdeka' }} &middot;
        Total: {{ $questions->count() }} soal
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kunci</th>
                <th>No</th>
                <th>Kunci</th>
            </tr>
        </thead>
        <tbody>
            @php $half = (int) ceil($questions->count() / 2); @endphp
            @for($i = 0; $i < $half; $i++)
                @php
                    $left = $questions[$i] ?? null;
                    $right = $questions[$i + $half] ?? null;
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $left?->kunci_akhir ?: $left?->kunci }}</strong></td>
                    <td>{{ $right ? ($i + 1 + $half) : '' }}</td>
                    <td><strong>{{ $right ? ($right->kunci_akhir ?: $right->kunci) : '' }}</strong></td>
                </tr>
            @endfor
        </tbody>
    </table>
</body>
</html>
