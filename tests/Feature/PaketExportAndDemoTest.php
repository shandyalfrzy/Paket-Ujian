<?php

namespace Tests\Feature;

use App\Jobs\RegenerasiVarianJob;
use App\Models\BankSoal;
use App\Models\Paket;
use App\Models\SoalSumber;
use App\Models\SoalVarian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaketExportAndDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_rejecting_variant_triggers_regeneration_only_once(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Uji Regenerasi F7',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'uji.pdf',
            'path_berkas' => 'bank-soal/1/uji.pdf',
            'ukuran_berkas' => 512,
            'status' => BankSoal::STATUS_REVIEW_READY,
        ]);

        $paket = Paket::create(['bank_soal_id' => $bankSoal->id, 'kode' => 'A', 'status' => Paket::STATUS_DRAFT]);
        $sumber = SoalSumber::create([
            'bank_soal_id' => $bankSoal->id,
            'nomor' => 1,
            'pertanyaan' => 'Soal sumber 1',
            'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
            'kunci' => 'A',
            'materi' => 'Pancasila',
            'kompetensi' => 'Memahami Pancasila',
            'level_kognitif' => 'C2',
        ]);

        $varian = SoalVarian::create([
            'bank_soal_id' => $bankSoal->id,
            'paket_id' => $paket->id,
            'soal_sumber_id' => $sumber->id,
            'nomor' => 1,
            'pertanyaan' => 'Varian awal',
            'opsi' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
            'kunci' => 'A',
            'status' => SoalVarian::STATUS_LOLOS,
            'keputusan_guru' => 'pending',
            'sudah_diregenerasi' => false,
        ]);

        // Penolakan pertama memicu RegenerasiVarianJob
        $this->actingAs($user)
            ->patch(route('packages.questions.review', ['package' => $bankSoal->id, 'question' => $varian->id]), [
                'review_status' => 'rejected',
            ])
            ->assertRedirect();

        Queue::assertPushed(RegenerasiVarianJob::class, 1);

        // Setelah sudah diregenerasi 1x, penolakan kedua TIDAK boleh memicu regenerasi lagi
        $varian->update(['sudah_diregenerasi' => true]);

        $this->actingAs($user)
            ->patch(route('packages.questions.review', ['package' => $bankSoal->id, 'question' => $varian->id]), [
                'review_status' => 'rejected',
            ])
            ->assertRedirect();

        Queue::assertPushed(RegenerasiVarianJob::class, 1);
    }

    public function test_demo_mode_replays_complete_bank_soal_and_exports_pdf_and_word(): void
    {
        Storage::fake('local');
        Http::fake(); // Pastikan Mode Demo tidak memanggil API eksternal

        $user = User::factory()->create();

        // F9: Replay demo
        $response = $this->actingAs($user)->post(route('packages.demo'));
        $bankSoal = BankSoal::first();
        $this->assertNotNull($bankSoal);
        $response->assertRedirect(route('packages.review', $bankSoal));

        $this->assertSame(BankSoal::STATUS_REVIEW_READY, $bankSoal->status);
        $this->assertCount(3, $bankSoal->soalSumber);
        $this->assertCount(2, $bankSoal->paket);
        $this->assertCount(6, $bankSoal->soalVarian);
        Http::assertNothingSent();

        // F9: Unduh PDF contoh
        $sampleRes = $this->actingAs($user)->get(route('packages.demo.pdf'));
        $sampleRes->assertOk();

        $this->actingAs($user)
            ->post(route('packages.questions.approve-all', $bankSoal))
            ->assertRedirect();

        $this->assertSame(6, $bankSoal->soalVarian()->where('keputusan_guru', 'approved')->count());

        // Setujui semua varian Paket A lalu rakit (F8)
        $paketA = $bankSoal->paket()->where('kode', 'A')->firstOrFail();

        $this->actingAs($user)
            ->post(route('packages.assemble', $bankSoal))
            ->assertRedirect();

        $this->assertSame(BankSoal::STATUS_COMPLETED, $bankSoal->fresh()->status);

        foreach ($paketA->soalVarian()->get() as $v) {
            $this->assertNotEmpty($v->opsi_akhir);
            $this->assertNotEmpty($v->kunci_akhir);
            // Teks jawaban benar pada kunci_akhir harus sama dengan teks jawaban benar sebelum pengacakan
            $this->assertSame($v->opsi[$v->kunci], $v->opsi_akhir[$v->kunci_akhir]);
        }

        // F8: Ekspor PDF & Word untuk soal, kunci; lembar_jawab hanya PDF
        foreach (['soal', 'kunci', 'lembar_jawab'] as $type) {
            $pdfRes = $this->actingAs($user)->get(route('packages.export', [
                'package' => $bankSoal->id,
                'paketKode' => 'A',
                'type' => $type,
                'format' => 'pdf',
            ]));
            $pdfRes->assertOk();
            $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

            $docxRes = $this->actingAs($user)->get(route('packages.export', [
                'package' => $bankSoal->id,
                'paketKode' => 'A',
                'type' => $type,
                'format' => 'docx',
            ]));

            if ($type === 'lembar_jawab') {
                $docxRes->assertStatus(422);
                $this->assertStringContainsString(
                    'Lembar jawab hanya tersedia dalam PDF agar bisa dikoreksi otomatis',
                    $docxRes->getContent(),
                );
            } else {
                $docxRes->assertOk();
            }
        }
    }
}
