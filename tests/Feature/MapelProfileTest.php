<?php

namespace Tests\Feature;

use App\Services\MapelProfile;
use Tests\TestCase;

class MapelProfileTest extends TestCase
{
    public function test_alias_ppkn_resolves_to_ppkn(): void
    {
        $this->assertSame('PPKn', MapelProfile::nama('ppkn'));
        $this->assertSame('PPKn', MapelProfile::nama('PKn'));
        $this->assertSame('PPKn', MapelProfile::nama('Pendidikan Pancasila'));
        $this->assertSame('teks', MapelProfile::resolve('pkn')['kelompok']);
    }

    public function test_sejarah_indonesia_resolves_to_sejarah_not_bahasa_indonesia(): void
    {
        $this->assertSame('Sejarah', MapelProfile::nama('Sejarah Indonesia'));
        $this->assertSame('Sejarah', MapelProfile::resolve('Sejarah Indonesia')['nama']);
        $this->assertSame('Bahasa Indonesia', MapelProfile::nama('Bahasa Indonesia'));
        $this->assertSame('Bahasa Indonesia', MapelProfile::nama('Bindo'));
    }

    public function test_unknown_mapel_is_accepted_and_uses_default_profile(): void
    {
        $profile = MapelProfile::resolve('Antropologi');

        $this->assertSame('Umum', $profile['nama']);
        $this->assertSame('teks', $profile['kelompok']);
        $this->assertSame(config('mapel.default.catatan'), MapelProfile::panduan('Antropologi'));
        $this->assertSame('Antropologi', MapelProfile::nama('Antropologi'));
    }

    public function test_empty_mapel_becomes_umum(): void
    {
        $this->assertSame('Umum', MapelProfile::nama(null));
        $this->assertSame('Umum', MapelProfile::nama(''));
        $this->assertSame('Umum', MapelProfile::nama('   '));
        $this->assertSame('Umum', MapelProfile::resolve(null)['nama']);
        $this->assertSame('Umum', MapelProfile::resolve('')['nama']);
    }

    public function test_matematika_is_grouped_as_hitung(): void
    {
        $this->assertSame('hitung', MapelProfile::resolve('Matematika')['kelompok']);
        $this->assertSame('hitung', MapelProfile::resolve('mtk')['kelompok']);
        $this->assertSame('Matematika', MapelProfile::nama('MTK'));
        $this->assertSame('hitung', MapelProfile::resolve('Fisika')['kelompok']);
        $this->assertSame('hitung', MapelProfile::resolve('Kimia')['kelompok']);
    }

    public function test_alias_does_not_match_inside_another_word(): void
    {
        $this->assertSame('Biografi', MapelProfile::nama('Biografi'));
        $this->assertSame('Umum', MapelProfile::resolve('Biografi')['nama']);

        $this->assertSame('Ekonomis', MapelProfile::nama('Ekonomis'));
        $this->assertSame('Umum', MapelProfile::resolve('Ekonomis')['nama']);

        $this->assertSame('Fisikawan', MapelProfile::nama('Fisikawan'));
        $this->assertSame('Umum', MapelProfile::resolve('Fisikawan')['nama']);

        $this->assertSame('Kimiawan', MapelProfile::nama('Kimiawan'));
        $this->assertSame('Umum', MapelProfile::resolve('Kimiawan')['nama']);
    }
}
