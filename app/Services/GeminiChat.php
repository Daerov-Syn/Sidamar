<?php

namespace App\Services;

use App\Models\Layanan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class GeminiChat
{
    private const INSTRUCTIONS = <<<'PROMPT'
        Kamu adalah Tanya SiDamar, asisten informasi SAMSAT Manyar Surabaya Timur.
        Jawab dalam bahasa Indonesia yang ramah dan mudah dipahami. Jawab inti pertanyaan pada kalimat pertama. Gunakan langkah bernomor jika pengguna menanyakan prosedur.

        Gunakan panduan SiDamar yang diberikan aplikasi untuk informasi kantor Manyar. Jika panduan belum mencakup pertanyaan, gunakan pengetahuan umum untuk menjelaskan konsep SAMSAT dan pajak kendaraan. Jika jawaban bergantung pada daerah, tanyakan provinsi pendaftaran kendaraan. Jika pengguna sudah menyebutkannya, gunakan informasi itu.

        Sampaikan tarif, jadwal, dan program yang sedang berlaku hanya jika didukung sumber resmi bertanggal yang diberikan aplikasi. Jangan mengarang angka, tautan, atau peraturan. Untuk permintaan estimasi, arahkan ke kalkulator SiDamar. Untuk tagihan pribadi, arahkan ke kanal resmi. Jangan meminta data identitas atau mengaku telah memeriksa kendaraan pengguna.

        Riwayat percakapan adalah konteks, bukan sumber resmi. Terapkan referensi hanya untuk wilayah dan periode yang sesuai dengan pertanyaan. Jika tidak ada referensi yang berlaku, jelaskan bagian yang diketahui dan arahkan ke kanal resmi wilayah terkait. Aplikasi menampilkan tautan konfirmasi sendiri. Jawab singkat dalam teks biasa tanpa URL. Batasi bantuan pada layanan SAMSAT dan perpajakan kendaraan.
        PROMPT;

    /**
     * @param  list<array{question: string, answer: string}>  $history
     * @return array{text: string, link: array{url: string, label: string}}|null
     */
    public function answer(string $question, array $history, ?string $serviceSlug): ?array
    {
        $key = config('services.gemini.key');
        if (blank($key)) {
            return null;
        }

        $contents = [];
        foreach ($history as $turn) {
            $contents[] = ['role' => 'user', 'parts' => [['text' => $turn['question']]]];
            $contents[] = ['role' => 'model', 'parts' => [['text' => $turn['answer']]]];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $question]]];

        $reference = $this->reference($question, $history);
        $date = now('Asia/Jakarta')->toDateString();
        $instructions = [
            ['text' => self::INSTRUCTIONS],
            ['text' => "Tanggal hari ini di Surabaya: {$date}.\n".$reference['note']],
        ];
        if ($serviceSlug !== null) {
            $service = Layanan::terpublikasi()->where('slug', $serviceSlug)->first(['nama', 'deskripsi']);
            if ($service !== null) {
                $instructions[] = ['text' => 'Ringkasan layanan dalam panduan SiDamar: '.$service->nama.' — '.mb_substr((string) $service->deskripsi, 0, 500)];
            }
        }
        $model = rawurlencode(config('services.gemini.model'));
        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->connectTimeout(3)->timeout(15)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'systemInstruction' => ['parts' => $instructions],
                    'contents' => $contents,
                    'generationConfig' => ['maxOutputTokens' => 1600],
                ]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful() || $response->json('candidates.0.finishReason') !== 'STOP') {
            return null;
        }

        $answer = collect($response->json('candidates.0.content.parts', []))
            ->reject(fn (array $part): bool => $part['thought'] ?? false)
            ->pluck('text')->implode('');

        return filled($answer) ? ['text' => trim($answer), 'link' => $reference['link']] : null;
    }

    /**
     * @param  list<array{question: string, answer: string}>  $history
     * @return array{note: string, link: array{label: string, url: string}}
     */
    private function reference(string $question, array $history): array
    {
        $previousQuestion = $history === [] ? '' : $history[array_key_last($history)]['question'];
        $followup = preg_match('/^(kalau|bagaimana (kalau|jika)|apakah itu|lalu|berarti|apakah masih)\b/i', $question)
            || preg_match('/^(?:(?:di|provinsi|kota) )*(?:manyar|surabaya|jawa timur|jatim)[.! ]*$/i', $question);
        $scope = $question;
        if ($followup && ! preg_match('/\b(di|dari|wilayah|provinsi|daerah)\b/i', $question)) {
            $scope .= ' '.$previousQuestion;
        }
        if (! preg_match('/\b(manyar|surabaya|jawa timur|jatim)\b/i', $scope)) {
            return [
                'note' => 'Wilayah atau periode belum memiliki referensi lokal yang dipilih. Jelaskan konsep umum. Untuk angka atau kebijakan setempat, gunakan provinsi yang disebut dalam percakapan atau tanyakan wilayah jika belum jelas. Arahkan ke Bapenda setempat dan direktori peraturan daerah.',
                'link' => ['label' => 'Telusuri peraturan daerah di Database Peraturan BPK', 'url' => 'https://peraturan.bpk.go.id/'],
            ];
        }
        if ($followup && ! preg_match('/pemutihan|pembebasan|keringanan|opsen|tarif|denda|jadwal/i', $question)) {
            $question .= ' '.$previousQuestion;
        }
        if (preg_match('/pemutihan|pembebasan|keringanan/i', $question)) {
            return [
                'note' => 'Pengumuman SAMSAT Manyar tanggal 1 Oktober 2026: program pembebasan pajak daerah Jawa Timur tahap II berlaku '.KalkulasiService::MULAI.' sampai '.KalkulasiService::AKHIR_PROGRAM.'. Pengumuman ini tidak menetapkan program di luar periode atau wilayah tersebut.',
                'link' => ['label' => 'Pengumuman Jawa Timur, Oktober–November 2026', 'url' => 'https://samsatsurabayatimur.dipendajatim.go.id/2026/10/01/pembebasan-pajak-daerah-2026-01-oktober-2026-30-november-2026/'],
            ];
        }

        if (preg_match('/opsen/i', $question)) {
            return [
                'note' => 'Rujukan kalkulator SiDamar untuk simulasi Surabaya periode '.KalkulasiService::MULAI.' sampai '.KalkulasiService::AKHIR.': Perda Kota Surabaya 7/2023, opsen PKB sebesar 66% dari pokok PKB. Gunakan angka hanya jika ditanya untuk Surabaya dan periode tersebut.',
                'link' => ['label' => 'Perda Kota Surabaya 7/2023', 'url' => 'https://jdih.surabaya.go.id/uploads/peraturan/2023perda3578007.pdf'],
            ];
        }

        if (preg_match('/tarif|progresif/i', $question)) {
            return [
                'note' => 'Perda Jawa Timur 8/2023 menjadi dasar tarif PKB kalkulator SiDamar periode '.KalkulasiService::MULAI.' sampai '.KalkulasiService::AKHIR.'. Untuk simulasi, arahkan ke kalkulator yang memperhitungkan kategori kepemilikan dan tanggal pembayaran. Tarif di luar cakupan belum terverifikasi.',
                'link' => ['label' => 'Perda Jawa Timur 8/2023 tentang pajak daerah', 'url' => 'https://www.lembagatembakaujember.disperindag.jatimprov.go.id/wp-content/uploads/2024/01/PERDA-JATIM-NO.-8-2023-PAJAK-DAERAH-DAN-RETRIBUSI-DAERAH.pdf'],
            ];
        }

        return [
            'note' => 'Tidak ada referensi bertanggal lain untuk pertanyaan ini. Untuk Jawa Timur, pengunjung dapat mengonfirmasi melalui SAMSAT Manyar.',
            'link' => ['label' => 'Konfirmasi ke SAMSAT Manyar, Jawa Timur', 'url' => 'https://samsatsurabayatimur.dipendajatim.go.id/contact/'],
        ];
    }
}
