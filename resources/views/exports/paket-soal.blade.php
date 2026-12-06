<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $bankSoal->judul }} - Paket {{ $paket->kode }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c1714; line-height: 1.5; }
        .header { border-bottom: 2px solid #1c1714; padding-bottom: 8px; margin-bottom: 16px; }
        .header h1 { font-size: 15px; margin: 0 0 4px 0; }
        .meta { font-size: 10px; color: #555; }
        .badge { float: right; border: 1.5px solid #1c1714; padding: 3px 10px; font-weight: bold; font-size: 12px; }
        .question { margin-bottom: 12px; page-break-inside: avoid; }
        .options { margin: 4px 0 0 18px; padding: 0; list-style: none; }
        .options li { margin-bottom: 2px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="badge">PAKET {{ $paket->kode }}</div>
        <h1>{{ $bankSoal->judul }}</h1>
        <div class="meta">
            Mata Pelajaran: {{ $bankSoal->mata_pelajaran ?: 'Umum' }} &middot;
            Kurikulum: {{ $bankSoal->kurikulum ?: 'Merdeka' }} &middot;
            Jumlah Soal: {{ $questions->count() }}
        </div>
    </div>

    @foreach($questions as $index => $q)
        <div class="question">
            <div><strong>{{ $index + 1 }}.</strong> {{ $q->pertanyaan }}</div>
            <ul class="options">
                @foreach(($q->opsi_akhir ?: $q->opsi ?? []) as $huruf => $teks)
                    <li><strong>{{ $huruf }}.</strong> {{ $teks }}</li>
                @endforeach
            </ul>
        </div>
    @endforeach
</body>
</html>
