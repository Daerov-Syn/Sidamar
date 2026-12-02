<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PencarianPublik
{
    /** @return list<array{label: string, url: string, excerpt: string}> */
    public function cari(string $question): array
    {
        $words = preg_replace('/\b(apa(kah)?|itu|bagaimana|mengapa|kenapa|yang|dan|di|tolong|bisa|jelaskan|cari(kan)?|berikan|informasi|tentang|sumber|terbaru|berita|saya|dari|adalah)\b/iu', ' ', $question);
        $query = Str::limit(Str::squish(preg_replace('/[^\pL\pN -]/u', ' ', $words)), 160, '');
        if ($query === '') {
            return [];
        }

        $responses = Http::pool(fn (Pool $pool): array => [
            $pool->as('wiki')->withUserAgent('SiDamar/1.0 (https://sidam-ar.vercel.app)')->timeout(4)
                ->get('https://id.wikipedia.org/w/api.php', [
                    'action' => 'query', 'format' => 'json', 'formatversion' => 2,
                    'generator' => 'search', 'gsrsearch' => $query, 'gsrlimit' => 3,
                    'prop' => 'extracts', 'exintro' => 1, 'explaintext' => 1, 'exchars' => 700,
                ]),
            $pool->as('news')->timeout(4)->get('https://news.google.com/rss/search', [
                'q' => $query, 'hl' => 'id', 'gl' => 'ID', 'ceid' => 'ID:id',
            ]),
        ]);

        $sources = [];
        $wiki = $responses['wiki'];
        if ($wiki instanceof Response && $wiki->successful()) {
            foreach (collect($wiki->json('query.pages', []))->sortBy('index') as $page) {
                if (filled($page['extract'] ?? null) && filled($page['title'] ?? null)) {
                    $sources[] = [
                        'label' => 'Wikipedia · '.$page['title'],
                        'url' => 'https://id.wikipedia.org/wiki/'.rawurlencode(str_replace(' ', '_', $page['title'])),
                        'excerpt' => mb_substr($page['extract'], 0, 700),
                    ];
                }
            }
        }

        $news = $responses['news'];
        if ($news instanceof Response && $news->successful()) {
            $feed = simplexml_load_string($news->body(), options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $publishers = [];
            foreach ($feed->channel->item ?? [] as $item) {
                $url = (string) $item->link;
                $publisher = trim((string) $item->source);
                $title = trim((string) $item->title);
                if ($title === '' || isset($publishers[$publisher]) || ! str_starts_with($url, 'https://news.google.com/rss/articles/')) {
                    continue;
                }
                $sources[] = ['label' => $title, 'url' => $url, 'excerpt' => 'Hanya judul berita, '.(string) $item->pubDate.': '.$title];
                $publishers[$publisher] = true;
                if (count($publishers) === 3) {
                    break;
                }
            }
        }

        return $sources;
    }
}
