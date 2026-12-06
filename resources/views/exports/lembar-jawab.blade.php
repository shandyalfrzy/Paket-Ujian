<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Jawab - {{ $bankSoal->judul }} - Paket {{ $paket->kode }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        .top { border: 2px solid #111; padding: 10px; margin-bottom: 12px; }
        .pkg-code { float: right; font-size: 16px; font-weight: bold; border: 2px solid #111; padding: 4px 12px; }
        .identity { border: 1.5px dashed #444; padding: 8px 10px; margin-bottom: 14px; font-size: 10px; }
        .grid { width: 100%; border-collapse: separate; border-spacing: 6px; }
        .num { width: 28px; font-weight: bold; text-align: right; }
        .box { width: 34px; height: 22px; border: 1.5px solid #111; text-align: center; }
    </style>
</head>
<body>
    <div class="top">
        <div class="pkg-code">KODE PAKET: {{ $paket->kode }}</div>
        <strong>LEMBAR JAWAB UJIAN</strong><br>
        <span>{{ $bankSoal->judul }} ({{ $bankSoal->mata_pelajaran ?: 'Umum' }})</span>
    </div>

    <div class="identity">
        <strong>AREA IDENTITAS (TERPISAH):</strong>
        Kode Siswa / No. Absen: _______________________ &nbsp;&nbsp; Kelas: ____________
    </div>

    <table class="grid">
        @php $half = (int) ceil($questions->count() / 2); @endphp
        @for($i = 0; $i < $half; $i++)
            @php
                $leftNo = $i + 1;
                $rightNo = $i + 1 + $half;
            @endphp
            <tr>
                <td class="num">{{ $leftNo }}.</td>
                <td class="box"></td>
                <td style="width: 30px;"></td>
                @if($rightNo <= $questions->count())
                    <td class="num">{{ $rightNo }}.</td>
                    <td class="box"></td>
                @else
                    <td></td>
                    <td></td>
                @endif
            </tr>
        @endfor
    </table>
</body>
</html>
