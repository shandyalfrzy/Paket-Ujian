<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Jawab - {{ $bankSoal->judul }} - Paket {{ $paket->kode }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            width: {{ $layout['page']['width_mm'] }}mm;
            height: {{ $layout['page']['height_mm'] }}mm;
            position: relative;
            font-family: DejaVu Sans, sans-serif;
            color: #111111;
            background: #ffffff;
        }
        .marker {
            position: absolute;
            background: #000000;
        }
        .box {
            position: absolute;
            border: 0.4mm solid #111111;
        }
        .kode-paket {
            position: absolute;
            border: 0.6mm solid #111111;
            text-align: center;
        }
        .kode-paket-label {
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: 0.5pt;
            margin-top: 1.5mm;
            color: #444444;
        }
        .kode-paket-val {
            font-size: 18pt;
            font-weight: bold;
            line-height: 1.1;
        }
        .header-title {
            font-size: 12pt;
            font-weight: bold;
            margin: 1.5mm 0 0.8mm 2.5mm;
        }
        .header-sub {
            font-size: 8.5pt;
            color: #333333;
            margin: 0 0 0 2.5mm;
        }
        .field-row {
            margin: 2.8mm 3mm 0 3mm;
            font-size: 8.5pt;
        }
        .field-line {
            display: inline-block;
            border-bottom: 0.3mm solid #333333;
            width: 66mm;
            height: 4mm;
        }
        .absen-title {
            font-size: 7.5pt;
            font-weight: bold;
            text-align: center;
            margin-top: 1.2mm;
            letter-spacing: 0.4pt;
        }
        .absen-digit-label {
            position: absolute;
            font-size: 7pt;
            font-weight: bold;
            color: #333333;
        }
        .petunjuk {
            position: absolute;
            background: #f3f4f6;
            border: 0.3mm solid #333333;
            font-size: 7.5pt;
            line-height: 1.2;
            padding: 1.6mm 2.5mm;
        }
        .q-num {
            position: absolute;
            width: 8mm;
            height: 6mm;
            line-height: 6mm;
            text-align: right;
            font-size: 8.5pt;
            font-weight: bold;
        }
        .bubble {
            position: absolute;
        }
    </style>
</head>
<body>
    @foreach($layout['corner_markers'] as $m)
        <div class="marker" style="left: {{ $m['x'] }}mm; top: {{ $m['y'] }}mm; width: {{ $m['size'] }}mm; height: {{ $m['size'] }}mm;"></div>
    @endforeach

    @php $om = $layout['orientation_marker']; @endphp
    <div class="marker" style="left: {{ $om['x'] }}mm; top: {{ $om['y'] }}mm; width: {{ $om['width'] }}mm; height: {{ $om['height'] }}mm;"></div>

    @php
        $headerArea = $layout['areas']['header'];
        $kodeArea = $layout['areas']['kode_paket'];
        $identitasArea = $layout['areas']['identitas'];
        $absenArea = $layout['areas']['absen'];
        $petunjukArea = $layout['areas']['petunjuk'];
    @endphp

    <div class="box" style="left: {{ $headerArea['x'] }}mm; top: {{ $headerArea['y'] }}mm; width: {{ $headerArea['width'] - $kodeArea['width'] - 2 }}mm; height: {{ $headerArea['height'] }}mm;">
        <div class="header-title">LEMBAR JAWAB UJIAN</div>
        <div class="header-sub">{{ $bankSoal->judul }} &mdash; {{ $bankSoal->mata_pelajaran ?: 'Umum' }}</div>
    </div>

    <div class="kode-paket" style="left: {{ $kodeArea['x'] }}mm; top: {{ $kodeArea['y'] }}mm; width: {{ $kodeArea['width'] }}mm; height: {{ $kodeArea['height'] }}mm;">
        <div class="kode-paket-label">KODE PAKET</div>
        <div class="kode-paket-val">{{ $paket->kode }}</div>
    </div>

    <div class="box" style="left: {{ $identitasArea['x'] }}mm; top: {{ $identitasArea['y'] }}mm; width: {{ $identitasArea['width'] }}mm; height: {{ $identitasArea['height'] }}mm;">
        <div class="field-row">Nama: <span class="field-line"></span></div>
        <div class="field-row">Kelas: <span class="field-line"></span></div>
        <div class="field-row" style="font-size: 7pt; color: #555555; margin-top: 2mm;">(Isi nama &amp; kelas dengan tulisan tangan)</div>
    </div>

    <div class="box" style="left: {{ $absenArea['x'] }}mm; top: {{ $absenArea['y'] }}mm; width: {{ $absenArea['width'] }}mm; height: {{ $absenArea['height'] }}mm;">
        <div class="absen-title">NOMOR ABSEN (2 DIGIT)</div>
    </div>

    @php
        $firstDigitY = collect($layout['absen_bubbles'])->firstWhere('digit', 1)['y'] ?? 47.0;
        $secondDigitY = collect($layout['absen_bubbles'])->firstWhere('digit', 2)['y'] ?? 56.0;
    @endphp
    <div class="absen-digit-label" style="left: {{ $absenArea['x'] + 2 }}mm; top: {{ $firstDigitY - 2.2 }}mm;">Puluhan</div>
    <div class="absen-digit-label" style="left: {{ $absenArea['x'] + 2 }}mm; top: {{ $secondDigitY - 2.2 }}mm;">Satuan</div>

    @foreach($layout['absen_bubbles'] as $b)
        @php
            $left = $b['x'] - ($b['diameter'] / 2);
            $top = $b['y'] - ($b['diameter'] / 2);
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">'
                . '<circle cx="12" cy="12" r="10.5" fill="#ffffff" stroke="#111111" stroke-width="1.5" />'
                . '<text x="12" y="15.8" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-size="10.5" font-weight="bold" fill="#9ca3af">' . e($b['nilai']) . '</text>'
                . '</svg>';
        @endphp
        <div class="bubble" style="left: {{ $left }}mm; top: {{ $top }}mm; width: {{ $b['diameter'] }}mm; height: {{ $b['diameter'] }}mm;">
            <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" style="width: {{ $b['diameter'] }}mm; height: {{ $b['diameter'] }}mm; display: block;" alt="{{ $b['nilai'] }}" />
        </div>
    @endforeach

    <div class="petunjuk" style="left: {{ $petunjukArea['x'] }}mm; top: {{ $petunjukArea['y'] }}mm; width: {{ $petunjukArea['width'] }}mm; height: {{ $petunjukArea['height'] }}mm;">
        <strong>Petunjuk:</strong> Hitamkan satu bulatan sepenuhnya. Jangan mencoret. Hapus bersih jika salah.
    </div>

    @foreach($layout['question_labels'] as $qLabel)
        <div class="q-num" style="left: {{ $qLabel['x'] }}mm; top: {{ $qLabel['y'] - (6.0 / 2) }}mm;">{{ $qLabel['nomor'] }}.</div>
    @endforeach

    @foreach($layout['answer_bubbles'] as $b)
        @php
            $left = $b['x'] - ($b['diameter'] / 2);
            $top = $b['y'] - ($b['diameter'] / 2);
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">'
                . '<circle cx="12" cy="12" r="10.5" fill="#ffffff" stroke="#111111" stroke-width="1.5" />'
                . '<text x="12" y="15.8" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-size="10.5" font-weight="bold" fill="#9ca3af">' . e($b['huruf']) . '</text>'
                . '</svg>';
        @endphp
        <div class="bubble" style="left: {{ $left }}mm; top: {{ $top }}mm; width: {{ $b['diameter'] }}mm; height: {{ $b['diameter'] }}mm;">
            <img src="data:image/svg+xml;base64,{{ base64_encode($svg) }}" style="width: {{ $b['diameter'] }}mm; height: {{ $b['diameter'] }}mm; display: block;" alt="{{ $b['huruf'] }}" />
        </div>
    @endforeach
</body>
</html>
