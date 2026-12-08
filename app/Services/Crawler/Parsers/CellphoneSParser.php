<?php

namespace App\Services\Crawler\Parsers;

use App\Core\FieldRegistry\FieldManager;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * CellphoneSParser — crawl thông số kỹ thuật từ trang sản phẩm CellphoneS.
 *
 * Dùng Symfony DomCrawler (đã có sẵn trong Laravel qua symfony/dom-crawler).
 * Fallback: regex nếu DOM selector không match.
 */
class CellphoneSParser
{
    private const BASE_URL = 'https://cellphones.com.vn';
    private const TIMEOUT  = 15;

    private const HEADERS = [
        'User-Agent'      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Accept-Language' => 'vi-VN,vi;q=0.9,en-US;q=0.8',
        'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
    ];

    /**
     * Crawl specs từ URL sản phẩm CellphoneS.
     *
     * @param  string $url  Full URL hoặc slug (vd: "iphone-15-pro-max.html")
     * @return array        ['spec_key' => 'spec_value', ...]
     */
    public function parse(string $url): array
    {
        $url = $this->normalizeUrl($url);

        try {
            $response = Http::withHeaders(self::HEADERS)
                ->timeout(self::TIMEOUT)
                ->get($url);

            if (! $response->successful()) {
                Log::warning("CellphoneSParser: HTTP {$response->status()} for {$url}");
                return [];
            }

            return $this->extractSpecs($response->body());
        } catch (\Throwable $e) {
            Log::error("CellphoneSParser error: {$e->getMessage()} — URL: {$url}");
            return [];
        }
    }

    /**
     * Extract specs từ HTML body.
     */
    public function extractSpecs(string $html): array
    {
        $specs = [];

        // Thử parse bằng DomCrawler nếu có
        if (class_exists(\Symfony\Component\DomCrawler\Crawler::class)) {
            $specs = $this->parseWithDomCrawler($html);
        }

        // Fallback: regex table parser
        if (empty($specs)) {
            $specs = $this->parseWithRegex($html);
        }

        return $specs;
    }

    // ─── DOM Crawler approach ────────────────────────────────────────────────

    private function parseWithDomCrawler(string $html): array
    {
        $crawler = new \Symfony\Component\DomCrawler\Crawler($html);
        $specs   = [];
        $fields  = FieldManager::all();

        // CellphoneS dùng nhiều selector khác nhau theo version
        $tableSelectors = [
            '.technical-content table tr',
            '.parameter-table tr',
            '.product-technical-content tr',
            'table.table-bordered tr',
            '.box-technical tr',
        ];

        $rows = null;
        foreach ($tableSelectors as $sel) {
            try {
                $found = $crawler->filter($sel);
                if ($found->count() > 0) {
                    $rows = $found;
                    break;
                }
            } catch (\Throwable) {}
        }

        if (! $rows || $rows->count() === 0) {
            return [];
        }

        // Build raw map: label → value từ HTML
        $rawMap = [];
        $rows->each(function ($row) use (&$rawMap) {
            $cells = $row->filter('td');
            if ($cells->count() >= 2) {
                $label = trim($cells->eq(0)->text());
                $value = trim($cells->eq(1)->text());
                if ($label && $value) {
                    $rawMap[$label] = $value;
                }
            }
        });

        // Map rawMap → field keys
        foreach ($fields as $key => $config) {
            $label = $config['label'];
            // Exact match
            if (isset($rawMap[$label])) {
                $specs[$key] = $rawMap[$label];
                continue;
            }
            // Partial match (case-insensitive)
            foreach ($rawMap as $rawLabel => $rawValue) {
                if (mb_stripos($rawLabel, $label) !== false || mb_stripos($label, $rawLabel) !== false) {
                    $specs[$key] = $rawValue;
                    break;
                }
            }
        }

        return $specs;
    }

    // ─── Regex fallback ──────────────────────────────────────────────────────

    private function parseWithRegex(string $html): array
    {
        $specs  = [];
        $fields = FieldManager::all();

        // Extract all <tr> blocks
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/si', $html, $trMatches);
        if (empty($trMatches[1])) {
            return [];
        }

        $rawMap = [];
        foreach ($trMatches[1] as $trContent) {
            preg_match_all('/<td[^>]*>(.*?)<\/td>/si', $trContent, $tdMatches);
            if (count($tdMatches[1]) >= 2) {
                $label = trim(strip_tags($tdMatches[1][0]));
                $value = trim(strip_tags($tdMatches[1][1]));
                if ($label && $value) {
                    $rawMap[$label] = $value;
                }
            }
        }

        foreach ($fields as $key => $config) {
            $label = $config['label'];
            if (isset($rawMap[$label])) {
                $specs[$key] = $rawMap[$label];
                continue;
            }
            foreach ($rawMap as $rawLabel => $rawValue) {
                if (mb_stripos($rawLabel, $label) !== false) {
                    $specs[$key] = $rawValue;
                    break;
                }
            }
        }

        return $specs;
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function normalizeUrl(string $url): string
    {
        if (str_starts_with($url, 'http')) {
            return $url;
        }

        return rtrim(self::BASE_URL, '/') . '/' . ltrim($url, '/');
    }
}
