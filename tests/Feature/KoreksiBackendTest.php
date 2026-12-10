<?php

namespace Tests\Feature;

use App\Jobs\ProsesKoreksiUnggahanJob;
use App\Jobs\ProsesLembarKoreksiJob;
use App\Jobs\SelesaikanKoreksiUnggahanJob;
use App\Models\BankSoal;
use App\Models\KoreksiUnggahan;
use App\Models\LembarKoreksi;
use App\Models\Paket;
use App\Models\SoalSumber;
use App\Models\SoalVarian;
use App\Models\User;
use App\Services\KoreksiService;
use App\Services\OmrProcessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class KoreksiBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_koreksi_service_scores_against_kunci_akhir_not_kunci_and_counts_kosong_ganda_ragu_wrong(): void
    {
        Http::fake();
        Http::preventStrayRequests();

        $user = User::factory()->create();
        [$bankSoal, $paket] = $this->buatPaketSiap($user, [
            // Soal nomor 1: kunci asli A, kunci_akhir D
            ['nomor' => 1, 'kunci' => 'A', 'kunci_akhir' => 'D', 'keputusan' => 'approved'],
            // Soal nomor 2 ditolak -> HARUS dilewati dari urutan lembar jawab
            ['nomor' => 2, 'kunci' => 'B', 'kunci_akhir' => 'E', 'keputusan' => 'rejected'],
            // Soal nomor 3 menjadi nomor 2 di lembar: kunci asli A, kunci_akhir B
            ['nomor' => 3, 'kunci' => 'A', 'kunci_akhir' => 'B', 'keputusan' => 'approved'],
            // Soal nomor 4 menjadi nomor 3 di lembar: kunci_akhir C
            ['nomor' => 4, 'kunci' => 'A', 'kunci_akhir' => 'C', 'keputusan' => 'approved'],
            // Soal nomor 5 menjadi nomor 4 di lembar: kunci_akhir E
            ['nomor' => 5, 'kunci' => 'A', 'kunci_akhir' => 'E', 'keputusan' => 'approved'],
            // Soal nomor 6 menjadi nomor 5 di lembar: kunci_akhir A
            ['nomor' => 6, 'kunci' => 'B', 'kunci_akhir' => 'A', 'keputusan' => 'approved'],
        ]);

        $service = app(KoreksiService::class);

        $hasil = $service->hitung($paket, [
            // Nomor 1: cocok kunci_akhir (D) -> BENAR
            '1' => ['huruf' => 'D', 'status' => 'ok', 'nilai' => ['D' => 0.72]],
            // Nomor 2: cocok kunci asli (A) TAPI bukan kunci_akhir (B) -> SALAH
            '2' => ['huruf' => 'A', 'status' => 'ok', 'nilai' => ['A' => 0.71]],
            // Nomor 3: kosong -> SALAH (kosong)
            '3' => ['huruf' => null, 'status' => 'kosong', 'nilai' => ['C' => 0.01]],
            // Nomor 4: ganda -> SALAH
            '4' => ['huruf' => null, 'status' => 'ganda', 'nilai' => ['A' => 0.7, 'E' => 0.69]],
            // Nomor 5: ragu (meski huruf sarannya A == kunci_akhir A, belum dikonfirmasi) -> SALAH
            '5' => ['huruf' => 'A', 'status' => 'ragu', 'nilai' => ['A' => 0.21]],
        ]);

        $this->assertSame(1, $hasil['skor_benar']);
        $this->assertSame(3, $hasil['skor_salah']);
        $this->assertSame(1, $hasil['skor_kosong']);
        $this->assertSame(5, $hasil['skor_total']);
        $this->assertSame(20.0, $hasil['nilai']);
        Http::assertNothingSent();
    }

    public function test_koreksi_service_auto_assembles_paket_when_kunci_akhir_missing(): void
    {
        $user = User::factory()->create();
        [$bankSoal, $paket] = $this->buatPaketSiap($user, [
            ['nomor' => 1, 'kunci' => 'A', 'kunci_akhir' => null, 'keputusan' => 'approved'],
            ['nomor' => 2, 'kunci' => 'B', 'kunci_akhir' => null, 'keputusan' => 'approved'],
        ]);

        $questions = app(KoreksiService::class)->pastikanPaketSiap($paket);

        $this->assertCount(2, $questions);
        foreach ($questions as $q) {
            $this->assertNotEmpty($q->opsi_akhir);
            $this->assertNotEmpty($q->kunci_akhir);
        }
    }

    public function test_other_owner_is_forbidden_from_uploading_viewing_images_and_confirming(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $owner = User::factory()->create();
        $other = User::factory()->create();
        [$bankSoal, $paket] = $this->buatPaketSiap($owner, [
            ['nomor' => 1, 'kunci' => 'A', 'kunci_akhir' => 'C', 'keputusan' => 'approved'],
        ]);

        $imgPath = 'koreksi/' . $owner->id . '/1/halaman-001.png';
        $dbgPath = 'koreksi/' . $owner->id . '/1/debug/halaman-001.jpg';
        Storage::disk('local')->put($imgPath, $this->fakePngBytes());
        Storage::disk('local')->put($dbgPath, 'fake-jpg-bytes');

        $unggahan = KoreksiUnggahan::create([
            'bank_soal_id' => $bankSoal->id,
            'paket_id' => $paket->id,
            'nama_berkas' => 'siswa1.png',
            'path_berkas' => $imgPath,
            'jumlah_halaman' => 1,
            'status' => KoreksiUnggahan::STATUS_SELESAI,
        ]);

        $lembar = LembarKoreksi::create([
            'koreksi_unggahan_id' => $unggahan->id,
            'halaman' => 1,
            'path_gambar' => $imgPath,
            'path_debug' => $dbgPath,
            'status' => LembarKoreksi::STATUS_PERLU_CEK,
        ]);

        // Pemilik lain ditolak (403) pada semua endpoint
        $uploadFile = UploadedFile::fake()->createWithContent('foto.png', $this->fakePngBytes());
        $this->actingAs($other)
            ->post(route('koreksi.store'), ['paket_id' => $paket->id, 'berkas' => $uploadFile])
            ->assertForbidden();

        $this->actingAs($other)->get(route('koreksi.show', $unggahan))->assertForbidden();
        $this->actingAs($other)->get(route('koreksi.lembar.gambar', [$unggahan, $lembar]))->assertForbidden();
        $this->actingAs($other)->get(route('koreksi.lembar.debug', [$unggahan, $lembar]))->assertForbidden();
        $this->actingAs($other)
            ->patch(route('koreksi.lembar.konfirmasi', [$unggahan, $lembar]), [
                'nama_siswa' => 'Budi',
                'no_absen' => 7,
                'jawaban' => ['1' => 'C'],
            ])
            ->assertForbidden();

        // Pemilik asli dapat mengakses gambar privat dan mengonfirmasi
        $this->actingAs($owner)->get(route('koreksi.lembar.gambar', [$unggahan, $lembar]))->assertOk();
        $this->actingAs($owner)->get(route('koreksi.lembar.debug', [$unggahan, $lembar]))->assertOk();
        $this->actingAs($owner)
            ->patch(route('koreksi.lembar.konfirmasi', [$unggahan, $lembar]), [
                'nama_siswa' => 'Siti Aminah',
                'no_absen' => 12,
                'jawaban' => ['1' => 'C'],
            ])
            ->assertRedirect();

        $lembar->refresh();
        $this->assertSame(LembarKoreksi::STATUS_DIKONFIRMASI, $lembar->status);
        $this->assertSame('Siti Aminah', $lembar->nama_siswa);
        $this->assertSame(12, $lembar->no_absen);
        $this->assertSame(1, $lembar->skor_benar);
        $this->assertSame(100.0, $lembar->nilai);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_invalid_uploads_are_rejected(): void
    {
        Storage::fake('local');
        Queue::fake();

        $user = User::factory()->create();
        [$bankSoal, $paket] = $this->buatPaketSiap($user, [
            ['nomor' => 1, 'kunci' => 'A', 'kunci_akhir' => 'A', 'keputusan' => 'approved'],
        ]);

        // 1. Format berkas tidak didukung (.txt)
        $txt = UploadedFile::fake()->createWithContent('catatan.txt', 'bukan gambar');
        $this->actingAs($user)
            ->post(route('koreksi.store'), ['paket_id' => $paket->id, 'berkas' => $txt])
            ->assertSessionHasErrors('berkas');

        // 2. Ukuran berkas melebihi batas 20 MB (20480 KB)
        $oversized = UploadedFile::fake()->create('terlalu-besar.pdf', 21000, 'application/pdf');
        $this->actingAs($user)
            ->post(route('koreksi.store'), ['paket_id' => $paket->id, 'berkas' => $oversized])
            ->assertSessionHasErrors('berkas');

        // 3. PDF lebih dari 60 halaman ditolak dengan pesan jelas
        $pdfBanyakHalaman = "%PDF-1.4\n" . str_repeat("/Type /Page\n", 65) . "%%EOF\n";
        $bigPdf = UploadedFile::fake()->createWithContent('kelas-banyak.pdf', $pdfBanyakHalaman);
        $this->actingAs($user)
            ->post(route('koreksi.store'), ['paket_id' => $paket->id, 'berkas' => $bigPdf])
            ->assertSessionHasErrors('berkas');

        // 4. Paket tanpa soal disetujui ditolak
        $paketKosong = Paket::create(['bank_soal_id' => $bankSoal->id, 'kode' => 'B', 'status' => Paket::STATUS_DRAFT]);
        $png = UploadedFile::fake()->createWithContent('lembar.png', $this->fakePngBytes());
        $this->actingAs($user)
            ->post(route('koreksi.store'), ['paket_id' => $paketKosong->id, 'berkas' => $png])
            ->assertSessionHasErrors('paket_id');

        $this->assertDatabaseCount('koreksi_unggahan', 0);
        Queue::assertNothingPushed();
    }

    public function test_job_chain_processes_image_and_handles_script_failure_without_outgoing_http(): void
    {
        Storage::fake('local');
        Http::fake();
        Http::preventStrayRequests();

        $user = User::factory()->create();
        [$bankSoal, $paket] = $this->buatPaketSiap($user, [
            ['nomor' => 1, 'kunci' => 'A', 'kunci_akhir' => 'B', 'keputusan' => 'approved'],
            ['nomor' => 2, 'kunci' => 'C', 'kunci_akhir' => 'D', 'keputusan' => 'approved'],
        ]);

        // Skenario 1: OMR berhasil membaca lembar (1 benar, 1 kosong)
        $mockOk = Mockery::mock(OmrProcessService::class);
        $mockOk->shouldReceive('bacaLembar')
            ->once()
            ->andReturnUsing(function (string $img, array $layout, ?string $debugPath): array {
                if ($debugPath) {
                    @mkdir(dirname($debugPath), 0777, true);
                    file_put_contents($debugPath, 'debug-image');
                }

                return [
                    'ok' => true,
                    'no_absen' => ['angka' => 14],
                    'jawaban' => [
                        '1' => ['huruf' => 'B', 'status' => 'ok', 'nilai' => ['B' => 0.74]],
                        '2' => ['huruf' => null, 'status' => 'kosong', 'nilai' => ['D' => 0.01]],
                    ],
                ];
            });
        $this->app->instance(OmrProcessService::class, $mockOk);

        $fileOk = UploadedFile::fake()->createWithContent('siswa-14.png', $this->fakePngBytes());
        $this->actingAs($user)
            ->post(route('koreksi.store'), ['paket_id' => $paket->id, 'berkas' => $fileOk])
            ->assertRedirect();

        $unggahanOk = KoreksiUnggahan::latest('id')->firstOrFail();
        $this->assertSame(KoreksiUnggahan::STATUS_SELESAI, $unggahanOk->status);
        $this->assertSame(1, $unggahanOk->jumlah_halaman);

        $lembarOk = $unggahanOk->lembar()->firstOrFail();
        $this->assertSame(LembarKoreksi::STATUS_PERLU_CEK, $lembarOk->status);
        $this->assertSame(14, $lembarOk->no_absen);
        $this->assertSame(1, $lembarOk->skor_benar);
        $this->assertSame(2, $lembarOk->skor_total);
        $this->assertSame(50.0, $lembarOk->nilai);
        $this->assertNotNull($lembarOk->path_debug);
        Storage::disk('local')->assertExists($lembarOk->path_debug);

        // Skenario 2: Skrip Python gagal (penanda tidak ditemukan) -> status lembar & unggahan menjadi gagal dengan pesan jelas
        $mockFail = Mockery::mock(OmrProcessService::class);
        $mockFail->shouldReceive('bacaLembar')
            ->once()
            ->andReturn([
                'ok' => false,
                'kode' => 'E_PENANDA_TIDAK_LENGKAP',
                'pesan' => 'Empat kotak hitam di sudut lembar tidak ditemukan.',
            ]);
        $this->app->instance(OmrProcessService::class, $mockFail);

        $fileFail = UploadedFile::fake()->createWithContent('buram.png', $this->fakePngBytes());
        $this->actingAs($user)
            ->post(route('koreksi.store'), ['paket_id' => $paket->id, 'berkas' => $fileFail])
            ->assertRedirect();

        $unggahanFail = KoreksiUnggahan::latest('id')->firstOrFail();
        $this->assertSame(KoreksiUnggahan::STATUS_GAGAL, $unggahanFail->status);
        $this->assertStringContainsString('Empat kotak hitam', (string) $unggahanFail->pesan_error);

        $lembarFail = $unggahanFail->lembar()->firstOrFail();
        $this->assertSame(LembarKoreksi::STATUS_GAGAL, $lembarFail->status);
        $this->assertStringContainsString('Empat kotak hitam', (string) $lembarFail->pesan_error);

        // Tidak ada panggilan HTTP keluar sama sekali selama koreksi
        Http::assertNothingSent();
    }

    public function test_missing_python_binary_produces_clear_message_and_failed_hook_prevents_stuck_status(): void
    {
        Storage::fake('local');
        Http::fake();
        Http::preventStrayRequests();

        config()->set('omr.python_binary', 'python_tidak_ada_di_sistem_12345');

        $user = User::factory()->create();
        [$bankSoal, $paket] = $this->buatPaketSiap($user, [
            ['nomor' => 1, 'kunci' => 'A', 'kunci_akhir' => 'A', 'keputusan' => 'approved'],
        ]);

        $imgPath = 'koreksi/' . $user->id . '/99/lembar.png';
        Storage::disk('local')->put($imgPath, $this->fakePngBytes());

        $unggahan = KoreksiUnggahan::create([
            'bank_soal_id' => $bankSoal->id,
            'paket_id' => $paket->id,
            'nama_berkas' => 'lembar.png',
            'path_berkas' => $imgPath,
            'jumlah_halaman' => 1,
            'status' => KoreksiUnggahan::STATUS_DIPROSES,
        ]);

        $lembar = LembarKoreksi::create([
            'koreksi_unggahan_id' => $unggahan->id,
            'halaman' => 1,
            'path_gambar' => $imgPath,
            'status' => LembarKoreksi::STATUS_DIPROSES,
        ]);

        (new ProsesLembarKoreksiJob($lembar->id))->handle(app(KoreksiService::class), app(OmrProcessService::class));

        $lembar->refresh();
        $this->assertSame(LembarKoreksi::STATUS_GAGAL, $lembar->status);
        $this->assertStringContainsString('Python', (string) $lembar->pesan_error);

        // Verifikasi method failed() langsung menandai gagal dan tidak membuat unggahan macet
        $lembar->update(['status' => LembarKoreksi::STATUS_DIPROSES, 'pesan_error' => null]);
        (new ProsesLembarKoreksiJob($lembar->id))->failed(new RuntimeException('Melebihi batas waktu'));

        $this->assertSame(LembarKoreksi::STATUS_GAGAL, $lembar->fresh()->status);
        $this->assertSame(KoreksiUnggahan::STATUS_GAGAL, $unggahan->fresh()->status);
        $this->assertSame('Melebihi batas waktu', $unggahan->fresh()->pesan_error);

        Http::assertNothingSent();
    }

    /**
     * @param  array<int, array{nomor: int, kunci: string, kunci_akhir: string|null, keputusan: string}>  $soalList
     * @return array{0: BankSoal, 1: Paket}
     */
    private function buatPaketSiap(User $user, array $soalList): array
    {
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Ujian Uji Koreksi',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'bank.pdf',
            'path_berkas' => 'bank-soal/' . $user->id . '/bank.pdf',
            'ukuran_berkas' => 1024,
            'jumlah_soal' => count($soalList),
            'status' => BankSoal::STATUS_COMPLETED,
        ]);

        $paket = Paket::create([
            'bank_soal_id' => $bankSoal->id,
            'kode' => 'A',
            'status' => Paket::STATUS_SIAP,
        ]);

        $opsi = ['A' => 'Opsi A', 'B' => 'Opsi B', 'C' => 'Opsi C', 'D' => 'Opsi D', 'E' => 'Opsi E'];

        foreach ($soalList as $item) {
            $sumber = SoalSumber::create([
                'bank_soal_id' => $bankSoal->id,
                'nomor' => $item['nomor'],
                'pertanyaan' => 'Soal sumber ' . $item['nomor'],
                'opsi' => $opsi,
                'kunci' => $item['kunci'],
            ]);

            SoalVarian::create([
                'bank_soal_id' => $bankSoal->id,
                'paket_id' => $paket->id,
                'soal_sumber_id' => $sumber->id,
                'nomor' => $item['nomor'],
                'pertanyaan' => 'Soal varian ' . $item['nomor'],
                'opsi' => $opsi,
                'kunci' => $item['kunci'],
                'opsi_akhir' => $item['kunci_akhir'] !== null ? $opsi : null,
                'kunci_akhir' => $item['kunci_akhir'],
                'status' => $item['keputusan'] === 'approved' ? SoalVarian::STATUS_DISETUJUI : SoalVarian::STATUS_DITOLAK,
                'keputusan_guru' => $item['keputusan'],
            ]);
        }

        return [$bankSoal, $paket];
    }

    private function fakePngBytes(): string
    {
        // PNG 1x1 valid agar lolos validasi MIME Laravel
        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
    }
}
