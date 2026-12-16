<?php

namespace Tests\Feature;

use App\Jobs\ProsesBankSoalJob;
use App\Jobs\ProsesSoalJob;
use App\Jobs\SelesaikanBankSoalJob;
use App\Models\BankSoal;
use App\Models\LlmLog;
use App\Models\Paket;
use App\Models\SoalSumber;
use App\Models\SoalVarian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class AiPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config()->set('services.gemini.key', 'test-fake-key');
        config()->set('services.gemini.key_2', null);
        config()->set('services.gemini.model', 'gemini-2.5-flash');
        config()->set('services.gemini.verifier_model', 'gemini-2.5-flash-lite');
    }

    public function test_full_ai_pipeline_parses_analyzes_generates_verifies_and_reaches_review_ready(): void
    {
        $user = User::factory()->create();
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Ujian PPKn Bab 1',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'ppkn.pdf',
            'path_berkas' => 'bank-soal/1/ppkn.pdf',
            'ukuran_berkas' => 2048,
            'teks_ekstrak' => "1. Sila pertama Pancasila berbunyi...\nA. Ketuhanan Yang Maha Esa\nB. Kemanusiaan\nC. Persatuan\nD. Kerakyatan\nE. Keadilan\nKunci: A",
            'status' => BankSoal::STATUS_QUEUED,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                // 1. Parser (F2)
                ->push($this->geminiJsonResponse([
                    'soal' => [[
                        'nomor' => 1,
                        'pertanyaan' => 'Sila pertama Pancasila berbunyi ...',
                        'opsi' => [
                            'A' => 'Ketuhanan Yang Maha Esa',
                            'B' => 'Kemanusiaan yang adil dan beradab',
                            'C' => 'Persatuan Indonesia',
                            'D' => 'Kerakyatan yang dipimpin oleh hikmat kebijaksanaan',
                            'E' => 'Keadilan sosial bagi seluruh rakyat Indonesia',
                        ],
                        'kunci' => 'A',
                    ]],
                ]))
                // 2. Analisis (F3)
                ->push($this->geminiJsonResponse([
                    'materi' => 'Nilai-nilai Pancasila',
                    'kompetensi' => 'Mengidentifikasi bunyi sila Pancasila',
                    'level_kognitif' => 'C1',
                ]))
                // 3. Generate Paket A (F4)
                ->push($this->geminiJsonResponse([
                    'pertanyaan' => 'Makna sila pertama Pancasila dalam kehidupan bernegara tercermin pada ...',
                    'opsi' => [
                        'A' => 'Pengakuan terhadap Tuhan Yang Maha Esa',
                        'B' => 'Kebebasan berdagang antarwilayah',
                        'C' => 'Penyeragaman budaya daerah',
                        'D' => 'Pembatasan musyawarah desa',
                        'E' => 'Penghapusan lembaga peradilan',
                    ],
                    'kunci' => 'A',
                ]))
                // 4. Verifikasi Paket A (F5)
                ->push($this->geminiJsonResponse([
                    'jawaban' => 'A',
                    'ambigu' => false,
                    'alasan' => 'Opsi A tepat dan tidak ambigu.',
                ]))
                // 5. Generate Paket B (F4)
                ->push($this->geminiJsonResponse([
                    'pertanyaan' => 'Sikap yang sesuai dengan pengamalan sila pertama Pancasila di sekolah adalah ...',
                    'opsi' => [
                        'A' => 'Menghormati teman yang sedang beribadah',
                        'B' => 'Menghindari kerja bakti kelas',
                        'C' => 'Memaksakan pendapat dalam rapat OSIS',
                        'D' => 'Menolak hasil musyawarah bersama',
                        'E' => 'Mengabaikan tata tertib upacara',
                    ],
                    'kunci' => 'A',
                ]))
                // 6. Verifikasi Paket B (F5)
                ->push($this->geminiJsonResponse([
                    'jawaban' => 'A',
                    'ambigu' => false,
                    'alasan' => 'Hanya opsi A yang mencerminkan sila pertama.',
                ])),
        ]);

        ProsesBankSoalJob::dispatchSync($bankSoal->id);

        $bankSoal->refresh();
        $this->assertSame(BankSoal::STATUS_REVIEW_READY, $bankSoal->status);
        $this->assertSame(1, $bankSoal->jumlah_soal);
        $this->assertCount(1, $bankSoal->soalSumber);
        $this->assertSame('Nilai-nilai Pancasila', $bankSoal->soalSumber->first()->materi);
        $this->assertCount(2, $bankSoal->paket);
        $this->assertCount(2, $bankSoal->soalVarian);
        $this->assertTrue($bankSoal->soalVarian->every(fn (SoalVarian $v) => $v->status === SoalVarian::STATUS_LOLOS));

        // F10: Semua panggilan tercatat di llm_log termasuk model berbeda untuk verifikasi
        $this->assertSame(6, LlmLog::where('bank_soal_id', $bankSoal->id)->count());
        $this->assertDatabaseHas('llm_log', [
            'bank_soal_id' => $bankSoal->id,
            'peran_agen' => 'verifikasi',
            'model' => 'gemini-2.5-flash-lite',
            'hasil' => 'sukses',
        ]);

        // F7: Review halaman & simpan keputusan guru
        $varian = $bankSoal->soalVarian->first();
        $this->actingAs($user)
            ->get(route('packages.review', $bankSoal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Packages/Review')
                ->has('questions', 2)
                ->where('questions.0.verification_status', 'passed')
            );

        $this->actingAs($user)
            ->patch(route('packages.questions.review', ['package' => $bankSoal->id, 'question' => $varian->id]), [
                'review_status' => 'approved',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $varian->fresh()->keputusan_guru);
        $this->assertSame(SoalVarian::STATUS_DISETUJUI, $varian->fresh()->status);
    }

    public function test_verification_failure_triggers_repair_loop_and_marks_failed_after_two_retries(): void
    {
        $user = User::factory()->create();
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Uji Loop Perbaikan',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'loop.pdf',
            'path_berkas' => 'bank-soal/1/loop.pdf',
            'ukuran_berkas' => 1024,
            'teks_ekstrak' => '1. Contoh soal. A. Satu B. Dua C. Tiga D. Empat E. Lima Kunci: A',
            'status' => BankSoal::STATUS_QUEUED,
        ]);

        $variantPayload = [
            'pertanyaan' => 'Varian uji loop perbaikan',
            'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
            'kunci' => 'A',
        ];
        $failVerify = ['jawaban' => 'B', 'ambigu' => true, 'alasan' => 'Opsi A dan B sama-sama benar.'];
        $passVerify = ['jawaban' => 'A', 'ambigu' => false, 'alasan' => 'Jelas.'];

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push($this->geminiJsonResponse([
                    'soal' => [[
                        'nomor' => 1,
                        'pertanyaan' => 'Contoh soal',
                        'opsi' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat', 'E' => 'Lima'],
                        'kunci' => 'A',
                    ]],
                ]))
                ->push($this->geminiJsonResponse([
                    'materi' => 'Materi Uji',
                    'kompetensi' => 'Kompetensi Uji',
                    'level_kognitif' => 'C2',
                ]))
                // Paket A: generate -> verif gagal -> perbaiki #1 -> verif gagal -> perbaiki #2 -> verif gagal => GAGAL
                ->push($this->geminiJsonResponse($variantPayload))
                ->push($this->geminiJsonResponse($failVerify))
                ->push($this->geminiJsonResponse($variantPayload))
                ->push($this->geminiJsonResponse($failVerify))
                ->push($this->geminiJsonResponse($variantPayload))
                ->push($this->geminiJsonResponse($failVerify))
                // Paket B: generate -> verif lolos
                ->push($this->geminiJsonResponse($variantPayload))
                ->push($this->geminiJsonResponse($passVerify)),
        ]);

        ProsesBankSoalJob::dispatchSync($bankSoal->id);

        $varians = $bankSoal->soalVarian()->with('paket')->get()->keyBy(fn (SoalVarian $v) => $v->paket->kode);

        $this->assertSame(SoalVarian::STATUS_GAGAL, $varians['A']->status);
        $this->assertSame(2, $varians['A']->jumlah_percobaan);
        $this->assertStringContainsString('sama-sama benar', strtolower((string) $varians['A']->alasan_gagal));
        $this->assertSame(SoalVarian::STATUS_LOLOS, $varians['B']->status);
    }

    public function test_invalid_parser_schema_marks_bank_soal_failed_with_clear_message(): void
    {
        $user = User::factory()->create();
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Uji Skema Rusak',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'rusak.pdf',
            'path_berkas' => 'bank-soal/1/rusak.pdf',
            'ukuran_berkas' => 1024,
            'teks_ekstrak' => 'Teks acak tanpa format soal yang jelas.',
            'status' => BankSoal::STATUS_QUEUED,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(
                $this->geminiJsonResponse(['soal' => []])
            ),
        ]);

        ProsesBankSoalJob::dispatchSync($bankSoal->id);

        $bankSoal->refresh();
        $this->assertSame(BankSoal::STATUS_FAILED, $bankSoal->status);
        $this->assertStringContainsString('skema', strtolower((string) $bankSoal->pesan_error));
    }

    public function test_proses_bank_soal_job_dispatches_per_question_chain(): void
    {
        Bus::fake([ProsesSoalJob::class, SelesaikanBankSoalJob::class]);

        $user = User::factory()->create();
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Uji Chain',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'chain.pdf',
            'path_berkas' => 'bank-soal/1/chain.pdf',
            'ukuran_berkas' => 1024,
            'teks_ekstrak' => '1. Soal satu. A. 1 B. 2 C. 3 D. 4 E. 5 Kunci: A',
            'status' => BankSoal::STATUS_QUEUED,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(
                $this->geminiJsonResponse([
                    'soal' => [[
                        'nomor' => 1,
                        'pertanyaan' => 'Soal satu',
                        'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
                        'kunci' => 'A',
                    ]],
                ])
            ),
        ]);

        ProsesBankSoalJob::dispatchSync($bankSoal->id);

        Bus::assertChained([
            ProsesSoalJob::class,
            SelesaikanBankSoalJob::class,
        ]);
    }

    public function test_running_proses_soal_job_twice_is_idempotent(): void
    {
        $user = User::factory()->create();
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Uji Idempotent',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'idemp.pdf',
            'path_berkas' => 'bank-soal/1/idemp.pdf',
            'ukuran_berkas' => 1024,
            'teks_ekstrak' => '1. Soal',
            'status' => BankSoal::STATUS_PROCESSING,
        ]);

        Paket::create(['bank_soal_id' => $bankSoal->id, 'kode' => 'A', 'status' => Paket::STATUS_DRAFT]);
        Paket::create(['bank_soal_id' => $bankSoal->id, 'kode' => 'B', 'status' => Paket::STATUS_DRAFT]);

        $soalSumber = SoalSumber::create([
            'bank_soal_id' => $bankSoal->id,
            'nomor' => 1,
            'pertanyaan' => 'Soal sumber',
            'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
            'kunci' => 'A',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push($this->geminiJsonResponse(['materi' => 'M1', 'kompetensi' => 'K1', 'level_kognitif' => 'C2']))
                ->push($this->geminiJsonResponse([
                    'pertanyaan' => 'Varian A',
                    'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
                    'kunci' => 'A',
                ]))
                ->push($this->geminiJsonResponse(['jawaban' => 'A', 'ambigu' => false, 'alasan' => 'OK']))
                ->push($this->geminiJsonResponse([
                    'pertanyaan' => 'Varian B',
                    'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
                    'kunci' => 'A',
                ]))
                ->push($this->geminiJsonResponse(['jawaban' => 'A', 'ambigu' => false, 'alasan' => 'OK'])),
        ]);

        ProsesSoalJob::dispatchSync($soalSumber->id);
        $this->assertCount(2, $bankSoal->soalVarian()->get());
        $this->assertSame(5, LlmLog::where('bank_soal_id', $bankSoal->id)->count());

        // Jalankan ulang: analisis sudah di-cache dan kedua varian sudah lolos, tidak boleh memanggil LLM atau membuat varian baru
        ProsesSoalJob::dispatchSync($soalSumber->id);
        $this->assertCount(2, $bankSoal->soalVarian()->get());
        $this->assertSame(5, LlmLog::where('bank_soal_id', $bankSoal->id)->count());
    }

    public function test_failure_in_proses_soal_job_marks_bank_soal_failed_with_message(): void
    {
        $user = User::factory()->create();
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Uji Gagal Tengah',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'fail.pdf',
            'path_berkas' => 'bank-soal/1/fail.pdf',
            'ukuran_berkas' => 1024,
            'teks_ekstrak' => '1. Soal',
            'status' => BankSoal::STATUS_PROCESSING,
        ]);

        $soalSumber = SoalSumber::create([
            'bank_soal_id' => $bankSoal->id,
            'nomor' => 1,
            'pertanyaan' => 'Soal sumber',
            'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
            'kunci' => 'A',
        ]);

        $job = new ProsesSoalJob($soalSumber->id);
        $job->failed(new RuntimeException('Batas waktu job terlampaui.'));

        $bankSoal->refresh();
        $this->assertSame(BankSoal::STATUS_FAILED, $bankSoal->status);
        $this->assertSame('Batas waktu job terlampaui.', $bankSoal->pesan_error);
    }

    public function test_cancelled_bank_soal_stops_proses_soal_job(): void
    {
        Http::fake();

        $user = User::factory()->create();
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Uji Dibatalkan',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'cancel.pdf',
            'path_berkas' => 'bank-soal/1/cancel.pdf',
            'ukuran_berkas' => 1024,
            'teks_ekstrak' => '1. Soal',
            'status' => BankSoal::STATUS_CANCELLED,
        ]);

        Paket::create(['bank_soal_id' => $bankSoal->id, 'kode' => 'A', 'status' => Paket::STATUS_DRAFT]);

        $soalSumber = SoalSumber::create([
            'bank_soal_id' => $bankSoal->id,
            'nomor' => 1,
            'pertanyaan' => 'Soal sumber',
            'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
            'kunci' => 'A',
        ]);

        ProsesSoalJob::dispatchSync($soalSumber->id);

        Http::assertNothingSent();
        $this->assertCount(0, $bankSoal->soalVarian()->get());
        $this->assertSame(BankSoal::STATUS_CANCELLED, $bankSoal->fresh()->status);
    }

    public function test_agents_route_requests_across_two_api_keys_and_two_models(): void
    {
        config()->set('services.gemini.key', 'key-slot-1');
        config()->set('services.gemini.key_2', 'key-slot-2');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');
        config()->set('services.gemini.verifier_model', 'gemini-3.1-flash-lite');

        $user = User::factory()->create();
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Uji Dual Key & Model',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'dual.pdf',
            'path_berkas' => 'bank-soal/1/dual.pdf',
            'ukuran_berkas' => 1024,
            'teks_ekstrak' => '1. Contoh soal. A. Satu B. Dua C. Tiga D. Empat E. Lima Kunci: A',
            'status' => BankSoal::STATUS_QUEUED,
        ]);

        $variantPayload = [
            'pertanyaan' => 'Varian uji dual key',
            'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
            'kunci' => 'A',
        ];

        $captured = [];

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push($this->geminiJsonResponse([
                    'soal' => [[
                        'nomor' => 1,
                        'pertanyaan' => 'Contoh soal',
                        'opsi' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat', 'E' => 'Lima'],
                        'kunci' => 'A',
                    ]],
                ]))
                ->push($this->geminiJsonResponse([
                    'materi' => 'Materi Uji',
                    'kompetensi' => 'Kompetensi Uji',
                    'level_kognitif' => 'C2',
                ]))
                ->push($this->geminiJsonResponse($variantPayload))
                ->push($this->geminiJsonResponse(['jawaban' => 'B', 'ambigu' => true, 'alasan' => 'Perlu perbaikan']))
                ->push($this->geminiJsonResponse($variantPayload))
                ->push($this->geminiJsonResponse(['jawaban' => 'A', 'ambigu' => false, 'alasan' => 'Lolos']))
                ->push($this->geminiJsonResponse($variantPayload))
                ->push($this->geminiJsonResponse(['jawaban' => 'A', 'ambigu' => false, 'alasan' => 'Lolos'])),
        ]);

        ProsesBankSoalJob::dispatchSync($bankSoal->id);

        foreach (Http::recorded() as [$request]) {
            $captured[] = [
                'key' => $request->header('x-goog-api-key')[0] ?? null,
                'url' => $request->url(),
            ];
        }

        $this->assertCount(8, $captured);

        $this->assertSame('key-slot-1', $captured[0]['key']);
        $this->assertStringContainsString('/models/gemini-3.5-flash-lite:generateContent', $captured[0]['url']);

        $this->assertSame('key-slot-2', $captured[1]['key']);
        $this->assertStringContainsString('/models/gemini-3.1-flash-lite:generateContent', $captured[1]['url']);

        $this->assertSame('key-slot-1', $captured[2]['key']);
        $this->assertStringContainsString('/models/gemini-3.5-flash-lite:generateContent', $captured[2]['url']);

        $this->assertSame('key-slot-2', $captured[3]['key']);
        $this->assertStringContainsString('/models/gemini-3.1-flash-lite:generateContent', $captured[3]['url']);

        $this->assertSame('key-slot-1', $captured[4]['key']);
        $this->assertStringContainsString('/models/gemini-3.5-flash-lite:generateContent', $captured[4]['url']);

        $this->assertSame('key-slot-2', $captured[5]['key']);
        $this->assertStringContainsString('/models/gemini-3.1-flash-lite:generateContent', $captured[5]['url']);

        $this->assertSame('key-slot-1', $captured[6]['key']);
        $this->assertStringContainsString('/models/gemini-3.5-flash-lite:generateContent', $captured[6]['url']);

        $this->assertSame('key-slot-2', $captured[7]['key']);
        $this->assertStringContainsString('/models/gemini-3.1-flash-lite:generateContent', $captured[7]['url']);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function geminiJsonResponse(array $payload): array
    {
        return [
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    ]],
                ],
            ]],
        ];
    }
}
