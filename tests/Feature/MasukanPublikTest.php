<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Masukan;
use Tests\TestCase;

class MasukanPublikTest extends TestCase
{
    public function test_admin_can_publish_feedback_and_control_whether_its_name_is_shown(): void
    {
        $this->migrateServiceTables();

        $this->artisan('migrate', ['--path' => [
            'database/migrations/2024_01_01_000009_create_masukan_table.php',
            'database/migrations/2026_12_06_000000_add_publikasi_to_masukan_table.php',
            'database/migrations/2026_12_12_000001_add_tampilkan_nama_to_masukan_table.php',
        ]])->assertExitCode(0);

        $masukan = Masukan::create([
            'nama' => 'Nama Privat',
            'kontak' => 'pengunjung@example.com',
            'rating' => 4,
            'isi' => 'Mohon tambah tempat duduk. <script>alert(1)</script>',
            'status' => 'Selesai',
        ]);

        $halaman = route('masukan.create');
        $publikasi = route('admin.masukan.update-publikasi', $masukan);

        $this->get($halaman)->assertOk()->assertDontSee('Mohon tambah tempat duduk.');
        $this->patch($publikasi, ['terpublikasi' => '1', 'tampilkan_nama' => '1'])->assertRedirect(route('admin.login'));

        $this->actingAs(new Admin, 'admin');
        $this->patch($publikasi, ['terpublikasi' => '1'])->assertRedirect();
        $this->get($halaman)->assertOk()
            ->assertSee($masukan->isi)
            ->assertSeeText('Anonim')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee($masukan->nama)
            ->assertDontSee($masukan->kontak);

        $this->patch($publikasi, ['terpublikasi' => '1', 'tampilkan_nama' => '1'])->assertRedirect();
        $this->get($halaman)->assertOk()
            ->assertSeeTextInOrder([$masukan->nama, 'Mohon tambah tempat duduk.'])
            ->assertDontSee($masukan->kontak);

        $this->patch($publikasi, ['terpublikasi' => '1'])->assertRedirect();
        $this->get($halaman)->assertOk()
            ->assertSeeText('Anonim')
            ->assertDontSee($masukan->nama);

        $this->patch($publikasi, ['terpublikasi' => '0'])->assertRedirect();
        $this->get($halaman)->assertOk()->assertDontSee('Mohon tambah tempat duduk.');
    }
}
