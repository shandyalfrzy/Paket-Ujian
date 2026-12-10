<?php

namespace App\Http\Controllers;

use App\Http\Requests\KonfirmasiLembarRequest;
use App\Http\Requests\StoreKoreksiRequest;
use App\Jobs\ProsesKoreksiUnggahanJob;
use App\Models\BankSoal;
use App\Models\KoreksiUnggahan;
use App\Models\LembarKoreksi;
use App\Models\Paket;
use App\Services\KoreksiService;
use App\Services\OmrProcessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KoreksiController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;

        $unggahanList = KoreksiUnggahan::with(['bankSoal', 'paket'])
            ->withCount([
                'lembar',
                'lembar as perlu_cek_count' => fn ($q) => $q->where('status', LembarKoreksi::STATUS_PERLU_CEK),
                'lembar as dikonfirmasi_count' => fn ($q) => $q->where('status', LembarKoreksi::STATUS_DIKONFIRMASI),
                'lembar as gagal_count' => fn ($q) => $q->where('status', LembarKoreksi::STATUS_GAGAL),
            ])
            ->whereHas('bankSoal', fn ($q) => $q->where('user_id', $userId))
            ->latest()
            ->paginate(10)
            ->through(fn (KoreksiUnggahan $item) => [
                'id' => $item->id,
                'nama_berkas' => $item->nama_berkas,
                'bank_soal_judul' => $item->bankSoal?->judul ?? '-',
                'mata_pelajaran' => $item->bankSoal?->mata_pelajaran,
                'paket_kode' => $item->paket?->kode ?? '-',
                'jumlah_halaman' => $item->jumlah_halaman,
                'lembar_count' => $item->lembar_count,
                'perlu_cek_count' => $item->perlu_cek_count,
                'dikonfirmasi_count' => $item->dikonfirmasi_count,
                'gagal_count' => $item->gagal_count,
                'status' => $item->status,
                'pesan_error' => $item->pesan_error,
                'created_at' => $item->created_at?->toISOString(),
            ]);

        return Inertia::render('Koreksi/Index', [
            'unggahanList' => $unggahanList,
        ]);
    }

    public function create(Request $request): Response
    {
        $userId = $request->user()->id;

        $paketTersedia = Paket::with('bankSoal')
            ->withCount([
                'soalVarian as approved_count' => fn ($q) => $q->where('keputusan_guru', 'approved'),
            ])
            ->whereHas('bankSoal', fn ($q) => $q
                ->where('user_id', $userId)
                ->where('status', BankSoal::STATUS_COMPLETED)
            )
            ->orderByDesc('bank_soal_id')
            ->orderBy('kode')
            ->get()
            ->filter(fn (Paket $p) => $p->approved_count > 0)
            ->values()
            ->map(fn (Paket $p) => [
                'id' => $p->id,
                'bank_soal_id' => $p->bank_soal_id,
                'judul' => $p->bankSoal?->judul ?? '-',
                'mata_pelajaran' => $p->bankSoal?->mata_pelajaran,
                'kode' => $p->kode,
                'jumlah_soal' => $p->approved_count,
            ]);

        $selectedPaketId = null;
        if ($reqPaketId = $request->integer('paket_id')) {
            if ($paketTersedia->contains(fn ($p) => $p['id'] === $reqPaketId)) {
                $selectedPaketId = $reqPaketId;
            }
        } elseif ($reqBankId = $request->integer('bank_soal_id')) {
            $kode = strtoupper(trim((string) $request->input('kode', '')));
            $match = $kode !== ''
                ? $paketTersedia->first(fn ($p) => $p['bank_soal_id'] === $reqBankId && $p['kode'] === $kode)
                : $paketTersedia->first(fn ($p) => $p['bank_soal_id'] === $reqBankId);
            if ($match) {
                $selectedPaketId = $match['id'];
            }
        }

        return Inertia::render('Koreksi/Create', [
            'paketTersedia' => $paketTersedia,
            'selectedPaketId' => $selectedPaketId,
            'batas' => [
                'max_mb' => (int) round(((int) config('omr.max_file_size_kb', 20480)) / 1024),
                'max_halaman' => (int) config('omr.max_pages', 60),
            ],
        ]);
    }

    public function store(
        StoreKoreksiRequest $request,
        KoreksiService $koreksiService,
        OmrProcessService $omr,
    ): RedirectResponse {
        $validated = $request->validated();
        $paket = Paket::with('bankSoal')->findOrFail((int) $validated['paket_id']);

        abort_if(!$paket->bankSoal || $paket->bankSoal->user_id !== $request->user()->id, 403);

        try {
            $koreksiService->pastikanPaketSiap($paket);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'paket_id' => $e->getMessage(),
            ]);
        }

        $file = $request->file('berkas');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $jumlahHalaman = 1;

        if ($ext === 'pdf') {
            $header = @file_get_contents($file->getRealPath(), false, null, 0, 5);
            if ($header !== '%PDF-') {
                throw ValidationException::withMessages([
                    'berkas' => 'Berkas tidak terbaca sebagai dokumen PDF yang valid.',
                ]);
            }

            $maxPages = (int) config('omr.max_pages', 60);
            $halamanTerdeteksi = $omr->hitungHalamanPdf($file->getRealPath());
            if ($halamanTerdeteksi !== null && $halamanTerdeteksi > $maxPages) {
                throw ValidationException::withMessages([
                    'berkas' => "Jumlah halaman PDF ({$halamanTerdeteksi} halaman) melebihi batas maksimal {$maxPages} halaman per unggahan.",
                ]);
            }
            $jumlahHalaman = $halamanTerdeteksi ?? 0;
        }

        $unggahan = KoreksiUnggahan::create([
            'bank_soal_id' => $paket->bank_soal_id,
            'paket_id' => $paket->id,
            'nama_berkas' => $file->getClientOriginalName(),
            'path_berkas' => '',
            'jumlah_halaman' => $jumlahHalaman,
            'status' => KoreksiUnggahan::STATUS_ANTRE,
        ]);

        $storedPath = $file->store('koreksi/' . $request->user()->id . '/' . $unggahan->id, 'local');
        $unggahan->update(['path_berkas' => $storedPath]);

        ProsesKoreksiUnggahanJob::dispatch($unggahan->id);

        return redirect()->route('koreksi.show', $unggahan);
    }

    public function show(Request $request, KoreksiUnggahan $unggahan, KoreksiService $koreksiService): Response
    {
        $unggahan->load(['bankSoal', 'paket', 'lembar']);
        abort_if(!$unggahan->bankSoal || $unggahan->bankSoal->user_id !== $request->user()->id, 403);

        $soalMeta = [];
        try {
            $approved = $koreksiService->pastikanPaketSiap($unggahan->paket);
            foreach ($approved as $idx => $soal) {
                $opsi = $soal->opsi_akhir ?: ($soal->opsi ?? []);
                $soalMeta[] = [
                    'nomor' => $idx + 1,
                    'opsi' => array_keys(is_array($opsi) ? $opsi : []),
                    'kunci_akhir' => strtoupper((string) $soal->kunci_akhir),
                ];
            }
        } catch (RuntimeException) {
            $soalMeta = [];
        }

        // Urutkan: perlu_cek di paling atas (yang bermasalah duluan), lalu gagal, diproses, dikonfirmasi
        $urutanStatus = [
            LembarKoreksi::STATUS_PERLU_CEK => 0,
            LembarKoreksi::STATUS_GAGAL => 1,
            LembarKoreksi::STATUS_DIPROSES => 2,
            LembarKoreksi::STATUS_DIKONFIRMASI => 3,
        ];

        $lembarList = $unggahan->lembar
            ->sort(function (LembarKoreksi $a, LembarKoreksi $b) use ($urutanStatus): int {
                $sa = $urutanStatus[$a->status] ?? 9;
                $sb = $urutanStatus[$b->status] ?? 9;
                if ($sa !== $sb) {
                    return $sa <=> $sb;
                }
                if ($a->status === LembarKoreksi::STATUS_PERLU_CEK) {
                    $ma = $a->jumlahMasalahTerbaca() + ($a->no_absen === null ? 1 : 0);
                    $mb = $b->jumlahMasalahTerbaca() + ($b->no_absen === null ? 1 : 0);
                    if ($ma !== $mb) {
                        return $mb <=> $ma;
                    }
                }

                return $a->halaman <=> $b->halaman;
            })
            ->values()
            ->map(fn (LembarKoreksi $l) => [
                'id' => $l->id,
                'halaman' => $l->halaman,
                'no_absen' => $l->no_absen,
                'nama_siswa' => $l->nama_siswa,
                'jawaban_terbaca' => $l->jawaban_terbaca ?? [],
                'jawaban_final' => $l->jawaban_final,
                'status' => $l->status,
                'skor_benar' => $l->skor_benar,
                'skor_total' => $l->skor_total,
                'nilai' => $l->nilai,
                'pesan_error' => $l->pesan_error,
                'jumlah_masalah' => $l->jumlahMasalahTerbaca(),
                'has_debug' => !empty($l->path_debug),
                'gambar_url' => route('koreksi.lembar.gambar', [$unggahan->id, $l->id]),
                'debug_url' => !empty($l->path_debug)
                    ? route('koreksi.lembar.debug', [$unggahan->id, $l->id])
                    : null,
            ]);

        return Inertia::render('Koreksi/Show', [
            'unggahan' => [
                'id' => $unggahan->id,
                'bank_soal_id' => $unggahan->bank_soal_id,
                'bank_soal_judul' => $unggahan->bankSoal->judul,
                'mata_pelajaran' => $unggahan->bankSoal->mata_pelajaran,
                'paket_kode' => $unggahan->paket?->kode ?? '-',
                'nama_berkas' => $unggahan->nama_berkas,
                'jumlah_halaman' => $unggahan->jumlah_halaman,
                'status' => $unggahan->status,
                'pesan_error' => $unggahan->pesan_error,
                'created_at' => $unggahan->created_at?->toISOString(),
            ],
            'lembarList' => $lembarList,
            'soalMeta' => $soalMeta,
        ]);
    }

    public function konfirmasi(
        KonfirmasiLembarRequest $request,
        KoreksiUnggahan $unggahan,
        LembarKoreksi $lembar,
        KoreksiService $koreksiService,
    ): RedirectResponse {
        $unggahan->load(['bankSoal', 'paket']);
        abort_if(!$unggahan->bankSoal || $unggahan->bankSoal->user_id !== $request->user()->id, 403);
        abort_if($lembar->koreksi_unggahan_id !== $unggahan->id, 404);

        $validated = $request->validated();
        $jawabanFinal = [];
        foreach ($validated['jawaban'] as $nomor => $huruf) {
            $clean = is_string($huruf) ? strtoupper(trim($huruf)) : null;
            $jawabanFinal[(string) $nomor] = ($clean === '' ? null : $clean);
        }

        $skor = $koreksiService->hitung($unggahan->paket, $jawabanFinal);

        $lembar->update([
            'nama_siswa' => isset($validated['nama_siswa']) && trim((string) $validated['nama_siswa']) !== ''
                ? trim((string) $validated['nama_siswa'])
                : null,
            'no_absen' => $validated['no_absen'] ?? null,
            'jawaban_final' => $jawabanFinal,
            'skor_benar' => $skor['skor_benar'],
            'skor_total' => $skor['skor_total'],
            'nilai' => $skor['nilai'],
            'status' => LembarKoreksi::STATUS_DIKONFIRMASI,
            'pesan_error' => null,
        ]);

        return back();
    }

    public function hasil(Request $request, KoreksiUnggahan $unggahan, KoreksiService $koreksiService): Response
    {
        $unggahan->load(['bankSoal', 'paket', 'lembar']);
        abort_if(!$unggahan->bankSoal || $unggahan->bankSoal->user_id !== $request->user()->id, 403);

        [$barisSiswa, $ringkasan] = $this->bangunDataHasil($unggahan, $koreksiService);

        return Inertia::render('Koreksi/Hasil', [
            'unggahan' => [
                'id' => $unggahan->id,
                'bank_soal_judul' => $unggahan->bankSoal->judul,
                'mata_pelajaran' => $unggahan->bankSoal->mata_pelajaran,
                'paket_kode' => $unggahan->paket?->kode ?? '-',
                'nama_berkas' => $unggahan->nama_berkas,
                'status' => $unggahan->status,
                'created_at' => $unggahan->created_at?->toISOString(),
            ],
            'barisSiswa' => $barisSiswa,
            'ringkasan' => $ringkasan,
        ]);
    }

    public function exportCsv(Request $request, KoreksiUnggahan $unggahan, KoreksiService $koreksiService): StreamedResponse
    {
        $unggahan->load(['bankSoal', 'paket', 'lembar']);
        abort_if(!$unggahan->bankSoal || $unggahan->bankSoal->user_id !== $request->user()->id, 403);

        [$barisSiswa] = $this->bangunDataHasil($unggahan, $koreksiService);

        $slug = Str::slug($unggahan->bankSoal->judul ?: 'koreksi');
        $kode = $unggahan->paket?->kode ?? 'A';
        $filename = "hasil-koreksi-{$slug}-paket-{$kode}.csv";

        return response()->streamDownload(function () use ($barisSiswa): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No', 'Nama Siswa', 'No Absen', 'Benar', 'Salah', 'Kosong', 'Total Soal', 'Nilai']);

            foreach ($barisSiswa as $idx => $row) {
                fputcsv($out, [
                    $idx + 1,
                    $row['nama_siswa'] ?: '-',
                    $row['no_absen'] !== null ? str_pad((string) $row['no_absen'], 2, '0', STR_PAD_LEFT) : '-',
                    $row['benar'],
                    $row['salah'],
                    $row['kosong'],
                    $row['total'],
                    number_format((float) $row['nilai'], 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function gambar(Request $request, KoreksiUnggahan $unggahan, LembarKoreksi $lembar): BinaryFileResponse
    {
        return $this->kirimGambarPrivat($request, $unggahan, $lembar, $lembar->path_gambar);
    }

    public function debug(Request $request, KoreksiUnggahan $unggahan, LembarKoreksi $lembar): BinaryFileResponse
    {
        return $this->kirimGambarPrivat($request, $unggahan, $lembar, $lembar->path_debug);
    }

    /**
     * Hanya lembar berstatus `dikonfirmasi` yang masuk ke hasil akhir dan statistik.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, mixed>}
     */
    private function bangunDataHasil(KoreksiUnggahan $unggahan, KoreksiService $koreksiService): array
    {
        $dikonfirmasi = $unggahan->lembar
            ->where('status', LembarKoreksi::STATUS_DIKONFIRMASI)
            ->sortBy(fn (LembarKoreksi $l) => [$l->no_absen ?? 9999, $l->halaman])
            ->values();

        $barisSiswa = [];
        $nilaiList = [];

        foreach ($dikonfirmasi as $lembar) {
            $jawaban = $lembar->jawaban_final ?? ($lembar->jawaban_terbaca ?? []);
            try {
                $skor = $koreksiService->hitung($unggahan->paket, $jawaban);
                $benar = $skor['skor_benar'];
                $salah = $skor['skor_salah'];
                $kosong = $skor['skor_kosong'];
                $total = $skor['skor_total'];
                $nilai = $skor['nilai'];
            } catch (RuntimeException) {
                $benar = $lembar->skor_benar;
                $total = $lembar->skor_total;
                $salah = max(0, $total - $benar);
                $kosong = 0;
                $nilai = $lembar->nilai;
            }

            $nilaiList[] = $nilai;
            $barisSiswa[] = [
                'id' => $lembar->id,
                'halaman' => $lembar->halaman,
                'nama_siswa' => $lembar->nama_siswa,
                'no_absen' => $lembar->no_absen,
                'benar' => $benar,
                'salah' => $salah,
                'kosong' => $kosong,
                'total' => $total,
                'nilai' => $nilai,
            ];
        }

        $perluCekCount = $unggahan->lembar
            ->whereIn('status', [
                LembarKoreksi::STATUS_PERLU_CEK,
                LembarKoreksi::STATUS_DIPROSES,
                LembarKoreksi::STATUS_GAGAL,
            ])
            ->count();

        $ringkasan = [
            'dikonfirmasi' => count($barisSiswa),
            'perlu_cek' => $perluCekCount,
            'total_lembar' => $unggahan->lembar->count(),
            'rata_rata' => count($nilaiList) > 0 ? round(array_sum($nilaiList) / count($nilaiList), 2) : null,
            'tertinggi' => count($nilaiList) > 0 ? max($nilaiList) : null,
            'terendah' => count($nilaiList) > 0 ? min($nilaiList) : null,
        ];

        return [$barisSiswa, $ringkasan];
    }

    private function kirimGambarPrivat(
        Request $request,
        KoreksiUnggahan $unggahan,
        LembarKoreksi $lembar,
        ?string $relativePath,
    ): BinaryFileResponse {
        $unggahan->load('bankSoal');
        abort_if(!$unggahan->bankSoal || $unggahan->bankSoal->user_id !== $request->user()->id, 403);
        abort_if($lembar->koreksi_unggahan_id !== $unggahan->id, 404);

        $disk = Storage::disk('local');
        abort_if(!$relativePath || !$disk->exists($relativePath), 404);

        return response()->file($disk->path($relativePath));
    }
}
