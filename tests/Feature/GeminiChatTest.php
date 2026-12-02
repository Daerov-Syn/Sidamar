<?php

namespace Tests\Feature;

use Database\Seeders\LayananSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GeminiChatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-only']);
        Http::preventStrayRequests();
    }

    public function test_chat_uses_a_published_guide_and_bounded_conversation_with_server_credentials(): void
    {
        $this->migrateServiceTables();
        $this->seed(LayananSeeder::class);
        $this->get('/')->assertOk()->assertSee('data-chat="/api/v1/chat"', false)->assertDontSee('test-only');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [
                ['thought' => true, 'text' => 'internal'], ['text' => 'Sebutkan provinsi pendaftaran kendaraan Anda.'],
            ]]]],
        ])]);
        $this->postJson('/api/v1/chat', [
            'question' => 'Kalau kendaraan saya dari luar provinsi?',
            'history' => [['question' => 'Apa itu lapor jual?', 'answer' => 'Ini layanan pelaporan kendaraan yang sudah dijual.']],
            'service' => 'lapor-jual',
        ])->assertOk()->assertJsonPath('data.text', 'Sebutkan provinsi pendaftaran kendaraan Anda.');
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-goog-api-key', 'test-only')
            && str_ends_with($request->url(), '/gemini-3.5-flash-lite:generateContent')
            && array_column($request['contents'], 'role') === ['user', 'model', 'user']
            && $request['contents'][2]['parts'][0]['text'] === 'Kalau kendaraan saya dari luar provinsi?'
            && str_contains($request['systemInstruction']['parts'][2]['text'], 'Lapor Jual'));
    }

    /** @return array<string, array{string}> */
    public static function privateMessages(): array
    {
        return [
            'nomor identitas' => ['NIK 3578 0123 4567 8901'],
            'pelat' => ['Kendaraan saya l 1234 yz'],
            'rangka' => ['MH1ABC1234K567890'],
            'otp' => ['OTP saya 4321'],
            'rekening' => ['Transfer ke rekening 12345678'],
            'kartu' => ['4111-1111-1111-1111'],
            'cvv' => ['CVV: 123'],
        ];
    }

    #[DataProvider('privateMessages')]
    public function test_private_data_in_any_turn_never_reaches_google(string $text): void
    {
        Http::fake();
        foreach ([
            ['question' => $text],
            ['question' => 'Apa itu PKB?', 'history' => [['question' => $text, 'answer' => 'Baik']]],
            ['question' => 'Apa itu PKB?', 'history' => [['question' => 'Kenapa?', 'answer' => $text]]],
        ] as $payload) {
            $this->postJson('/api/v1/chat', $payload)->assertUnprocessable()->assertJsonPath('error.code', 'PRIVATE_DATA');
        }
        Http::assertNothingSent();
    }

    public function test_limits_and_missing_key_do_not_contact_google(): void
    {
        Http::fake();
        config(['services.gemini.key' => '']);
        $this->postJson('/api/v1/chat', ['question' => str_repeat('x', 401)])->assertUnprocessable();
        $this->postJson('/api/v1/chat', ['question' => 'Halo', 'history' => array_fill(0, 3, ['question' => 'Apa?', 'answer' => 'Ya'])])->assertUnprocessable();
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/chat', ['question' => 'Apa itu PKB?'])->assertServiceUnavailable();
        }
        $this->postJson('/api/v1/chat', ['question' => 'Apa itu PKB?'])->assertTooManyRequests();
        Http::assertNothingSent();
    }

    public function test_quota_and_connection_failure_return_a_safe_fallback(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['error' => 'Provider detail'], 429)->pushFailedConnection(),
        ]);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/api/v1/chat', ['question' => 'Apa itu opsen PKB?'])
                ->assertServiceUnavailable()->assertJsonPath('error.code', 'AI_UNAVAILABLE')->assertDontSee('Provider detail');
        }
    }

    public function test_promo_context_states_both_dates_and_returns_an_official_link(): void
    {
        Http::fake(['*' => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'Periksa pengumuman terbaru.']]]]]])]);
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 1));
        $this->postJson('/api/v1/chat', ['question' => 'Masih ada pemutihan di Manyar?'])
            ->assertOk()->assertJsonPath('data.link.url', fn (string $url): bool => str_starts_with($url, 'https://samsatsurabayatimur.dipendajatim.go.id/'));
        Http::assertSent(function (Request $request): bool {
            $context = $request['systemInstruction']['parts'][1]['text'];

            return str_contains($context, '2026-10-01') && str_contains($context, '2026-11-30') && str_contains($context, '2026-12-01');
        });
    }

    public function test_general_answer_uses_live_extracts_and_links_to_multiple_publishers(): void
    {
        Http::fake([
            'id.wikipedia.org/*' => Http::response(['query' => ['pages' => [
                ['title' => 'Bakau', 'extract' => 'Bakau tumbuh di zona pasang surut.', 'index' => 1],
            ]]]),
            'news.google.com/*' => Http::response('<rss><channel>
                <item><title>Rehabilitasi mangrove</title><source>Media A</source><link>https://news.google.com/rss/articles/abc</link></item>
                <item><title>Berita kedua</title><source>Media B</source><link>https://news.google.com/rss/articles/def</link></item>
                <item><title>Invalid</title><source>Media C</source><link>javascript:alert(1)</link></item>
                </channel></rss>'),
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [
                ['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'Bakau tumbuh di zona pasang surut [1].']]]],
            ]]),
        ]);
        $this->postJson('/api/v1/chat', ['question' => 'Mengapa hutan mangrove penting?'])
            ->assertOk()->assertJsonCount(3, 'data.sources')->assertJsonPath('data.link', null)
            ->assertJsonPath('data.sources.0.url', 'https://id.wikipedia.org/wiki/Bakau')
            ->assertJsonPath('data.sources.2.label', 'Berita kedua');
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'generateContent')
            && str_contains($request['contents'][0]['parts'][1]['text'], 'Bakau tumbuh')
            && str_contains($request['contents'][0]['parts'][1]['text'], '[3] Berita kedua'));
        Http::assertNotSent(fn (Request $request): bool => ! str_contains($request->url(), 'generativelanguage.googleapis.com') && $request->hasHeader('x-goog-api-key'));
    }

    public function test_search_failures_do_not_imply_that_an_answer_was_verified(): void
    {
        Http::fake([
            'id.wikipedia.org/*' => Http::failedConnection(),
            'news.google.com/*' => Http::response('unavailable', 503),
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [
                ['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'Jawaban umum.']]]],
            ]]),
        ]);
        $this->postJson('/api/v1/chat', ['question' => 'Apa itu fotosintesis?'])
            ->assertOk()->assertJsonCount(0, 'data.sources')->assertSee('Penelusuran belum menemukan sumber');
    }

    public function test_readable_search_results_survive_a_gemini_quota_error(): void
    {
        Http::fake([
            'id.wikipedia.org/*' => Http::response(['query' => ['pages' => [
                ['title' => 'Fotosintesis', 'extract' => 'Proses menggunakan energi cahaya.', 'index' => 1],
            ]]]),
            'news.google.com/*' => Http::response('', 503),
            'generativelanguage.googleapis.com/*' => Http::response([], 429),
        ]);
        $this->postJson('/api/v1/chat', ['question' => 'Apa itu fotosintesis?'])
            ->assertOk()->assertSee('Ringkasan AI sedang tidak tersedia')
            ->assertJsonPath('data.sources.0.url', 'https://id.wikipedia.org/wiki/Fotosintesis');
    }
}
