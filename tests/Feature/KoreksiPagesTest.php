<?php

namespace Tests\Feature;

use App\Models\BankSoal;
use App\Models\KoreksiUnggahan;
use App\Models\LembarKoreksi;
use App\Models\Paket;
use App\Models\SoalSumber;
use App\Models\SoalVarian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KoreksiPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login_for_all_koreksi_routes(): void
    {
        $owner = User::factory()->create();
        [, , $unggahan] = $this->buatUnggahanContoh($owner);

        $this->get(route('koreksi.index'))->assertRedirect(route('login'));
        $this->get(route('koreksi.create'))->assertRedirect(route('login'));
        $this->post(route('koreksi.store'))->assertRedirect(route('login'));
        $this->get(route('koreksi.show', $unggahan))->assertRedirect(route('login'));
        $this->get(route('koreksi.hasil', $unggahan))->assertRedirect(route('login'));
        $this->get(route('koreksi.hasil.csv', $unggahan))->assertRedirect(route('login'));
    }

    public function test_koreksi_index_shows_only_authenticated_users_uploads(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        [, , $milikOwner] = $this->buatUnggahanContoh($owner, 'Ujian PPKn Owner');
        $this->buatUnggahanContoh($other, 'Ujian Rahasia Orang Lain');

        $this->actingAs($owner)
            ->get(route('koreksi.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Koreksi/Index')
                ->has('unggahanList.data', 1)
                ->where('unggahanList.data.0.id', $milikOwner->id)
                ->where('unggahanList.data.0.bank_soal_judul', 'Ujian PPKn Owner')
            );
    }

    public function test_koreksi_create_lists_completed_packages_and_preselects_from_shortcut(): void
    {
        $user = User::factory()->create();
        [$bankSelesai, $paketA] = $this->buatPaketSelesai($user, 'UAS Biologi', BankSoal::STATUS_COMPLETED);
        // Bank soal yang belum selesai tidak boleh masuk pilihan
        $this->buatPaketSelesai($user, 'Draft Belum Selesai', BankSoal::STATUS_REVIEW_READY);

        $this->actingAs($user)
            ->get(route('koreksi.create', ['bank_soal_id' => $bankSelesai->id, 'kode' => 'A']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Koreksi/Create')
                ->has('paketTersedia', 1)
                ->where('paketTersedia.0.id', $paketA->id)
                ->where('selectedPaketId', $paketA->id)
            );
    }

    public function test_koreksi_show_sorts_perlu_cek_first_and_validates_confirmation_flow(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        [, , $unggahan] = $this->buatUnggahanContoh($owner);

        $lembar1 = LembarKoreksi::create([
            'koreksi_unggahan_id' => $unggahan->id,
            'halaman' => 1,
            'path_gambar' => 'koreksi/1/h1.png',
            'no_absen' => 1,
            'nama_siswa' => 'Andi',
            'jawaban_terbaca' => [
                '1' => ['huruf' => 'B', 'status' => 'ok'],
                '2' => ['huruf' => 'D', 'status' => 'ok'],
            ],
            'jawaban_final' => ['1' => 'B', '2' => 'D'],
            'status' => LembarKoreksi::STATUS_DIKONFIRMASI,
            'skor_benar' => 2,
            'skor_total' => 2,
            'nilai' => 100.0,
        ]);

        $lembar2 = LembarKoreksi::create([
            'koreksi_unggahan_id' => $unggahan->id,
            'halaman' => 2,
            'path_gambar' => 'koreksi/1/h2.png',
            'no_absen' => 2,
            'jawaban_terbaca' => [
                '1' => ['huruf' => 'B', 'status' => 'ok'],
                '2' => ['huruf' => 'D', 'status' => 'ok'],
            ],
            'status' => LembarKoreksi::STATUS_PERLU_CEK,
            'skor_benar' => 2,
            'skor_total' => 2,
            'nilai' => 100.0,
        ]);

        $lembar3 = LembarKoreksi::create([
            'koreksi_unggahan_id' => $unggahan->id,
            'halaman' => 3,
            'path_gambar' => 'koreksi/1/h3.png',
            'no_absen' => null,
            'jawaban_terbaca' => [
                '1' => ['huruf' => null, 'status' => 'kosong'],
                '2' => ['huruf' => null, 'status' => 'ganda'],
            ],
            'status' => LembarKoreksi::STATUS_PERLU_CEK,
            'skor_benar' => 0,
            'skor_total' => 2,
            'nilai' => 0.0,
        ]);

        // Pemilik lain ditolak
        $this->actingAs($other)->get(route('koreksi.show', $unggahan))->assertForbidden();

        // Urutan: perlu_cek dengan masalah terbanyak (halaman 3) paling atas, lalu halaman 2, lalu dikonfirmasi (halaman 1)
        $this->actingAs($owner)
            ->get(route('koreksi.show', $unggahan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Koreksi/Show')
                ->has('lembarList', 3)
                ->where('lembarList.0.id', $lembar3->id)
                ->where('lembarList.1.id', $lembar2->id)
                ->where('lembarList.2.id', $lembar1->id)
                ->has('soalMeta', 2)
            );

        // Validasi konfirmasi menolak no_absen > 99 & huruf di luar A-E
        $this->actingAs($owner)
            ->patch(route('koreksi.lembar.konfirmasi', [$unggahan, $lembar3]), [
                'nama_siswa' => 'Dewi',
                'no_absen' => 150,
                'jawaban' => ['1' => 'Z', '2' => 'D'],
            ])
            ->assertSessionHasErrors(['no_absen', 'jawaban.1']);

        // Konfirmasi valid memperbarui skor dan status menjadi dikonfirmasi
        $this->actingAs($owner)
            ->patch(route('koreksi.lembar.konfirmasi', [$unggahan, $lembar3]), [
                'nama_siswa' => 'Dewi Kartika',
                'no_absen' => 15,
                'jawaban' => ['1' => 'B', '2' => null],
            ])
            ->assertRedirect();

        $lembar3->refresh();
        $this->assertSame(LembarKoreksi::STATUS_DIKONFIRMASI, $lembar3->status);
        $this->assertSame('Dewi Kartika', $lembar3->nama_siswa);
        $this->assertSame(15, $lembar3->no_absen);
        $this->assertSame(1, $lembar3->skor_benar);
        $this->assertSame(50.0, $lembar3->nilai);
    }

    public function test_koreksi_hasil_and_csv_include_only_confirmed_sheets(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        [, , $unggahan] = $this->buatUnggahanContoh($owner);

        // 2 lembar dikonfirmasi (nilai 100 dan 50) + 1 lembar belum dikonfirmasi
        LembarKoreksi::create([
            'koreksi_unggahan_id' => $unggahan->id,
            'halaman' => 1,
            'path_gambar' => 'koreksi/1/h1.png',
            'no_absen' => 5,
            'nama_siswa' => 'Rina',
            'jawaban_final' => ['1' => 'B', '2' => 'D'],
            'status' => LembarKoreksi::STATUS_DIKONFIRMASI,
            'skor_benar' => 2,
            'skor_total' => 2,
            'nilai' => 100.0,
        ]);

        LembarKoreksi::create([
            'koreksi_unggahan_id' => $unggahan->id,
            'halaman' => 2,
            'path_gambar' => 'koreksi/1/h2.png',
            'no_absen' => 8,
            'nama_siswa' => 'Budi',
            'jawaban_final' => ['1' => 'B', '2' => null],
            'status' => LembarKoreksi::STATUS_DIKONFIRMASI,
            'skor_benar' => 1,
            'skor_total' => 2,
            'nilai' => 50.0,
        ]);

        LembarKoreksi::create([
            'koreksi_unggahan_id' => $unggahan->id,
            'halaman' => 3,
            'path_gambar' => 'koreksi/1/h3.png',
            'no_absen' => 9,
            'nama_siswa' => 'Belum Dicek',
            'jawaban_terbaca' => ['1' => ['huruf' => 'A', 'status' => 'ok']],
            'status' => LembarKoreksi::STATUS_PERLU_CEK,
            'skor_benar' => 0,
            'skor_total' => 2,
            'nilai' => 0.0,
        ]);

        $this->actingAs($other)->get(route('koreksi.hasil', $unggahan))->assertForbidden();
        $this->actingAs($other)->get(route('koreksi.hasil.csv', $unggahan))->assertForbidden();

        $this->actingAs($owner)
            ->get(route('koreksi.hasil', $unggahan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Koreksi/Hasil')
                ->has('barisSiswa', 2)
                ->where('ringkasan.dikonfirmasi', 2)
                ->where('ringkasan.perlu_cek', 1)
                ->where('ringkasan.rata_rata', 75)
                ->where('ringkasan.tertinggi', 100)
                ->where('ringkasan.terendah', 50)
            );

        $csvRes = $this->actingAs($owner)->get(route('koreksi.hasil.csv', $unggahan));
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('Rina', $csvContent);
        $this->assertStringContainsString('Budi', $csvContent);
        $this->assertStringNotContainsString('Belum Dicek', $csvContent);
    }

    public function test_sidebar_menu_koreksi_is_active_across_all_koreksi_routes(): void
    {
        $owner = User::factory()->create();
        [, , $unggahan] = $this->buatUnggahanContoh($owner);

        // Pastikan seluruh rute halaman koreksi memakai pola koreksi.* dan aktif saat diakses
        $routesToCheck = [
            ['name' => 'koreksi.index', 'params' => []],
            ['name' => 'koreksi.create', 'params' => []],
            ['name' => 'koreksi.show', 'params' => [$unggahan]],
            ['name' => 'koreksi.hasil', 'params' => [$unggahan]],
        ];

        foreach ($routesToCheck as $r) {
            $this->actingAs($owner)
                ->get(route($r['name'], $r['params']))
                ->assertOk();

            $this->assertTrue(Route::is('koreksi.*'), "Rute {$r['name']} harus cocok pola koreksi.*");
        }

        // Pastikan item sidebar Koreksi terpasang dengan pola yang diminta tanpa mengubah langkah tutorial
        $layoutContent = file_get_contents(resource_path('js/Layouts/AuthenticatedLayout.vue'));
        $this->assertIsString($layoutContent);
        $this->assertStringContainsString('data-tutorial="nav-koreksi"', $layoutContent);
        $this->assertStringContainsString("route().current('koreksi.*')", $layoutContent);
        $this->assertStringContainsString("route('koreksi.index')", $layoutContent);

        $posHistory = strpos($layoutContent, 'data-tutorial="nav-history"');
        $posKoreksi = strpos($layoutContent, 'data-tutorial="nav-koreksi"');
        $posProfile = strpos($layoutContent, 'data-tutorial="nav-profile"');
        $this->assertNotFalse($posHistory);
        $this->assertNotFalse($posKoreksi);
        $this->assertNotFalse($posProfile);
        $this->assertTrue($posHistory < $posKoreksi && $posKoreksi < $posProfile);
    }

    /**
     * @return array{0: BankSoal, 1: Paket}
     */
    private function buatPaketSelesai(User $user, string $judul, string $status): array
    {
        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => $judul,
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'bank.pdf',
            'path_berkas' => 'bank-soal/' . $user->id . '/bank.pdf',
            'ukuran_berkas' => 1024,
            'jumlah_soal' => 2,
            'status' => $status,
        ]);

        $paket = Paket::create([
            'bank_soal_id' => $bankSoal->id,
            'kode' => 'A',
            'status' => Paket::STATUS_SIAP,
        ]);

        $opsi = ['A' => 'Opsi A', 'B' => 'Opsi B', 'C' => 'Opsi C', 'D' => 'Opsi D', 'E' => 'Opsi E'];
        foreach ([1 => 'B', 2 => 'D'] as $nomor => $kunciAkhir) {
            $sumber = SoalSumber::create([
                'bank_soal_id' => $bankSoal->id,
                'nomor' => $nomor,
                'pertanyaan' => "Soal {$nomor}",
                'opsi' => $opsi,
                'kunci' => 'A',
            ]);
            SoalVarian::create([
                'bank_soal_id' => $bankSoal->id,
                'paket_id' => $paket->id,
                'soal_sumber_id' => $sumber->id,
                'nomor' => $nomor,
                'pertanyaan' => "Varian {$nomor}",
                'opsi' => $opsi,
                'kunci' => 'A',
                'opsi_akhir' => $opsi,
                'kunci_akhir' => $kunciAkhir,
                'status' => SoalVarian::STATUS_DISETUJUI,
                'keputusan_guru' => 'approved',
            ]);
        }

        return [$bankSoal, $paket];
    }

    /**
     * @return array{0: BankSoal, 1: Paket, 2: KoreksiUnggahan}
     */
    private function buatUnggahanContoh(User $user, string $judul = 'Ujian PPKn'): array
    {
        [$bankSoal, $paket] = $this->buatPaketSelesai($user, $judul, BankSoal::STATUS_COMPLETED);

        $unggahan = KoreksiUnggahan::create([
            'bank_soal_id' => $bankSoal->id,
            'paket_id' => $paket->id,
            'nama_berkas' => 'kelas-xi.pdf',
            'path_berkas' => 'koreksi/' . $user->id . '/kelas-xi.pdf',
            'jumlah_halaman' => 3,
            'status' => KoreksiUnggahan::STATUS_SELESAI,
        ]);

        return [$bankSoal, $paket, $unggahan];
    }
}
