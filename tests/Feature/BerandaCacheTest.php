<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\KategoriLayanan;
use App\Models\Layanan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BerandaCacheTest extends TestCase
{
    public function test_homepage_reuses_service_summary_until_it_expires(): void
    {
        $this->migrateServiceTables();
        $category = KategoriLayanan::create(['nama' => 'Publik']);
        $service = Layanan::create(['nama' => 'Panduan awal', 'slug' => 'panduan', 'kategori_id' => $category->id, 'terpublikasi' => true]);
        $this->get('/')->assertOk()->assertSeeText('Panduan awal')->assertSeeText('0 berkas');
        $service->update(['nama' => 'Panduan terbaru']);

        DB::enableQueryLog();
        $this->get('/')->assertOk()->assertSeeText('Panduan awal');
        $this->assertEmpty(DB::getQueryLog());
        DB::disableQueryLog();

        $this->travel(5)->minutes();
        $this->get('/')->assertOk()->assertSeeText('Panduan terbaru')->assertDontSeeText('Panduan awal');
    }

    public function test_admin_changes_refresh_the_homepage_and_chat_catalog(): void
    {
        $this->migrateServiceTables();
        $this->actingAs(new Admin, 'admin');
        $category = KategoriLayanan::create(['nama' => 'Publik']);
        $fields = ['kategori_id' => $category->id, 'nama' => 'Layanan baru'];

        $this->get('/')->assertOk()->assertDontSeeText('Layanan baru');
        $this->post(route('admin.layanan.store'), $fields)->assertRedirect(route('admin.layanan.index'));
        $this->get('/')->assertOk()->assertSeeText('Layanan baru')->assertSeeText('0 berkas');

        $service = Layanan::firstOrFail();
        $this->put(route('admin.layanan.update', $service), $fields + ['berkas' => ['Dokumen baru']])
            ->assertRedirect(route('admin.layanan.index'));
        $this->get('/')->assertOk()->assertSeeText('1 berkas');

        $this->put(route('admin.layanan.update', $service), $fields + ['terpublikasi' => '0'])
            ->assertRedirect(route('admin.layanan.index'));
        $this->get('/')->assertOk()->assertDontSee('layanan-baru');
        $this->put(route('admin.layanan.update', $service), $fields + ['terpublikasi' => '1'])
            ->assertRedirect(route('admin.layanan.index'));
        $this->get('/')->assertOk()->assertSee('layanan-baru');
        $this->delete(route('admin.layanan.destroy', $service))->assertRedirect(route('admin.layanan.index'));
        $this->get('/')->assertOk()->assertDontSee('layanan-baru');
    }
}
