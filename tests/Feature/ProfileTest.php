<?php

namespace Tests\Feature;

use App\Models\BankSoal;
use App\Models\LlmLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_user_can_clear_their_account_data_while_keeping_account(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userBank = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Bank User',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'user.pdf',
            'path_berkas' => "bank-soal/{$user->id}/user.pdf",
            'ukuran_berkas' => 1024,
            'status' => BankSoal::STATUS_COMPLETED,
        ]);

        LlmLog::create([
            'bank_soal_id' => $userBank->id,
            'penyedia' => 'gemini',
            'model' => 'gemini-3.5-flash-lite',
            'peran_agen' => 'parser',
            'prompt' => 'test',
            'respons' => '{}',
            'durasi_ms' => 100,
            'hasil' => 'sukses',
        ]);

        Storage::disk('local')->put("bank-soal/{$user->id}/user.pdf", 'pdf');
        Storage::disk('local')->put("koreksi/{$user->id}/1/lembar.jpg", 'jpg');

        $otherBank = BankSoal::create([
            'user_id' => $otherUser->id,
            'judul' => 'Bank Lain',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'other.pdf',
            'path_berkas' => "bank-soal/{$otherUser->id}/other.pdf",
            'ukuran_berkas' => 1024,
            'status' => BankSoal::STATUS_COMPLETED,
        ]);

        $response = $this
            ->actingAs($user)
            ->delete('/profile/data', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh());
        $this->assertDatabaseMissing('bank_soal', ['id' => $userBank->id]);
        $this->assertDatabaseMissing('llm_log', ['bank_soal_id' => $userBank->id]);
        $this->assertDatabaseHas('bank_soal', ['id' => $otherBank->id]);
        Storage::disk('local')->assertMissing("bank-soal/{$user->id}/user.pdf");
        Storage::disk('local')->assertMissing("koreksi/{$user->id}/1/lembar.jpg");
    }

    public function test_correct_password_must_be_provided_to_clear_account_data(): void
    {
        $user = User::factory()->create();

        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => 'Bank Tetap Ada',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'keep.pdf',
            'path_berkas' => "bank-soal/{$user->id}/keep.pdf",
            'ukuran_berkas' => 1024,
            'status' => BankSoal::STATUS_COMPLETED,
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile/data', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertDatabaseHas('bank_soal', ['id' => $bankSoal->id]);
    }
}
