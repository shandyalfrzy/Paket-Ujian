<?php

namespace Tests\Feature;

use App\Jobs\ProsesBankSoalJob;
use App\Models\BankSoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BankSoalUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_authenticated_user_can_view_create_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('packages.create'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Packages/Create')
        );
    }

    public function test_valid_text_pdf_is_accepted_and_stored_in_bank_soal(): void
    {
        Storage::fake('local');
        Queue::fake();
        $user = User::factory()->create();

        $pdfContent = $this->buildMinimalPdf([
            '1. Pancasila sebagai dasar negara ditetapkan pada tanggal 18 Agustus 1945.',
            '2. Lambang negara Indonesia adalah Garuda Pancasila dengan semboyan Bhinneka Tunggal Ika.',
            '3. UUD NRI Tahun 1945 merupakan hukum dasar tertulis di Indonesia.',
        ]);

        $file = UploadedFile::fake()->createWithContent('bank-soal-ppkn.pdf', $pdfContent);

        $response = $this->actingAs($user)->post(route('packages.store'), [
            'title' => 'UAS PPKn Kelas XI',
            'subject' => 'PPKn',
            'version_count' => 3,
            'pdf_file' => $file,
        ]);

        $bankSoal = BankSoal::first();
        $this->assertNotNull($bankSoal);

        $response->assertRedirect(route('packages.show', $bankSoal));

        $this->assertSame($user->id, $bankSoal->user_id);
        $this->assertSame('UAS PPKn Kelas XI', $bankSoal->judul);
        $this->assertSame('PPKn', $bankSoal->mata_pelajaran);
        $this->assertSame('Merdeka', $bankSoal->kurikulum);
        $this->assertSame(3, $bankSoal->jumlah_versi);
        $this->assertSame('bank-soal-ppkn.pdf', $bankSoal->nama_berkas);
        $this->assertSame(3, $bankSoal->jumlah_soal);
        $this->assertSame(BankSoal::STATUS_QUEUED, $bankSoal->status);
        $this->assertStringContainsString('Pancasila', (string) $bankSoal->teks_ekstrak);
        Storage::disk('local')->assertExists($bankSoal->path_berkas);
        Queue::assertPushed(ProsesBankSoalJob::class, fn (ProsesBankSoalJob $job) => $job->bankSoalId === $bankSoal->id);

        $this->actingAs($user)
            ->get(route('packages.show', $bankSoal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Packages/Process')
                ->where('examPackage.id', $bankSoal->id)
                ->where('examPackage.title', 'UAS PPKn Kelas XI')
                ->where('examPackage.subject', 'PPKn')
                ->where('examPackage.version_count', 3)
                ->where('examPackage.source_filename', 'bank-soal-ppkn.pdf')
                ->where('examPackage.status', 'queued')
            );
    }

    public function test_scanned_pdf_without_text_layer_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $scannedPdf = $this->buildMinimalPdf([]);
        $file = UploadedFile::fake()->createWithContent('scan-ppkn.pdf', $scannedPdf);

        $response = $this->actingAs($user)
            ->from(route('packages.create'))
            ->post(route('packages.store'), [
                'title' => 'Bank Soal Scan',
                'subject' => 'PPKn',
                'version_count' => 2,
                'pdf_file' => $file,
            ]);

        $response->assertRedirect(route('packages.create'));
        $response->assertSessionHasErrors('pdf_file');
        $this->assertDatabaseCount('bank_soal', 0);
    }

    public function test_non_pdf_file_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $file = UploadedFile::fake()->createWithContent('catatan.txt', 'Ini bukan berkas PDF.');

        $response = $this->actingAs($user)
            ->from(route('packages.create'))
            ->post(route('packages.store'), [
                'title' => 'Bukan PDF',
                'version_count' => 2,
                'pdf_file' => $file,
            ]);

        $response->assertRedirect(route('packages.create'));
        $response->assertSessionHasErrors('pdf_file');
        $this->assertDatabaseCount('bank_soal', 0);
    }

    public function test_pdf_exceeding_50_questions_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $lines = [];
        for ($i = 1; $i <= 51; $i++) {
            $lines[] = "{$i}. Pertanyaan contoh nomor {$i} untuk pengujian batas maksimal soal.";
        }

        $file = UploadedFile::fake()->createWithContent('terlalu-banyak.pdf', $this->buildMinimalPdf($lines));

        $response = $this->actingAs($user)
            ->from(route('packages.create'))
            ->post(route('packages.store'), [
                'title' => 'Bank Soal 51 Nomor',
                'subject' => 'PPKn',
                'version_count' => 2,
                'pdf_file' => $file,
            ]);

        $response->assertRedirect(route('packages.create'));
        $response->assertSessionHasErrors('pdf_file');
        $this->assertDatabaseCount('bank_soal', 0);
    }

    public function test_invalid_version_count_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $file = UploadedFile::fake()->createWithContent(
            'valid.pdf',
            $this->buildMinimalPdf(['1. Contoh soal pilihan ganda yang memiliki teks terbaca.'])
        );

        $response = $this->actingAs($user)
            ->from(route('packages.create'))
            ->post(route('packages.store'), [
                'title' => 'Versi Tidak Valid',
                'version_count' => 4,
                'pdf_file' => $file,
            ]);

        $response->assertRedirect(route('packages.create'));
        $response->assertSessionHasErrors('version_count');
        $this->assertDatabaseCount('bank_soal', 0);
    }

    public function test_user_can_cancel_and_delete_own_bank_soal_and_others_are_forbidden(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $path = 'bank-soal/' . $owner->id . '/sample.pdf';
        Storage::disk('local')->put($path, $this->buildMinimalPdf(['1. Soal contoh.']));

        $bankSoal = BankSoal::create([
            'user_id' => $owner->id,
            'judul' => 'Paket Uji',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'sample.pdf',
            'path_berkas' => $path,
            'ukuran_berkas' => 1024,
            'jumlah_soal' => 1,
            'teks_ekstrak' => '1. Soal contoh.',
            'status' => BankSoal::STATUS_QUEUED,
        ]);

        $this->actingAs($other)->get(route('packages.show', $bankSoal))->assertForbidden();
        $this->actingAs($other)->post(route('packages.cancel', $bankSoal))->assertForbidden();
        $this->actingAs($other)->delete(route('packages.destroy', $bankSoal))->assertForbidden();

        $this->actingAs($owner)
            ->post(route('packages.cancel', $bankSoal))
            ->assertRedirect();

        $this->assertSame(BankSoal::STATUS_CANCELLED, $bankSoal->fresh()->status);

        $this->actingAs($owner)
            ->delete(route('packages.destroy', $bankSoal))
            ->assertRedirect(route('packages.index'));

        $this->assertDatabaseMissing('bank_soal', ['id' => $bankSoal->id]);
        Storage::disk('local')->assertMissing($path);
    }

    /**
     * Membuat dokumen PDF 1 halaman yang valid secara struktur untuk pengujian smalot/pdfparser.
     *
     * @param  array<int, string>  $lines
     */
    private function buildMinimalPdf(array $lines): string
    {
        $streamLines = [];
        if (!empty($lines)) {
            $streamLines[] = 'BT';
            $streamLines[] = '/F1 12 Tf';
            $streamLines[] = '50 750 Td';
            $streamLines[] = '14 TL';
            foreach ($lines as $index => $line) {
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                if ($index === 0) {
                    $streamLines[] = "({$escaped}) Tj";
                } else {
                    $streamLines[] = "T* ({$escaped}) Tj";
                }
            }
            $streamLines[] = 'ET';
        }

        $stream = implode("\n", $streamLines);
        $streamLength = strlen($stream);

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => "<< /Length {$streamLength} >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
