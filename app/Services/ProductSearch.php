<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Yazım hatasına toleranslı ürün araması. SCOUT_DRIVER=database iken kelimeler
 * ürün ve marka adlarına göre düzeltilir; Meilisearch gibi bir arama motoru
 * seçilirse toleransı motor sağlar.
 */
class ProductSearch
{
    private const VOCABULARY = 'storefront:search-vocabulary';

    /**
     * @var array<string, string> aranan kelimeler => düzeltilmiş hâli
     */
    private array $corrected = [];

    /**
     * @param  Builder<Product>  $query
     */
    public function apply(Builder $query, string $term): void
    {
        if ($this->usesSearchEngine()) {
            $query->whereIn('products.id', Product::search($term)->take(1000)->keys());

            return;
        }

        $query->matching($this->correct($term));
    }

    /**
     * Hiçbir üründe geçmeyen kelimeleri en yakın bilinen kelimeyle değiştirir: "ayakabı" → "ayakkabı".
     */
    public function correct(string $term): string
    {
        if ($this->usesSearchEngine()) {
            return $term;
        }

        return $this->corrected[$term] ??= $this->correctWords($term);
    }

    private function correctWords(string $term): string
    {
        $vocabulary = $this->vocabulary();

        return Str::of($term)->squish()->explode(' ')
            ->map(fn (string $word): string => $this->correctWord($word, $vocabulary))
            ->join(' ');
    }

    public function forgetVocabulary(): void
    {
        $this->corrected = [];

        Cache::forget(self::VOCABULARY);
    }

    /**
     * @param  array<string, string>  $vocabulary  Türkçe karaktersiz hâli => yazılışı
     */
    private function correctWord(string $word, array $vocabulary): string
    {
        $slug = Str::slug($word);
        $length = strlen($slug);

        if ($length < 3 || is_numeric($slug)) {
            return $word;
        }

        $best = $word;
        // Kısa kelimede 1, uzun kelimede en çok 2 harf hatası kabul edilir.
        $bestDistance = $length <= 5 ? 2 : 3;

        foreach ($vocabulary as $known => $original) {
            $known = (string) $known;

            if (str_contains($known, $slug)) {
                return $word;
            }

            // "ayakabi" kelimesi "ayakkabisi" ile değil, onun aynı uzunluktaki başıyla karşılaştırılır.
            foreach ([$length - 1, $length, $length + 1] as $size) {
                $distance = levenshtein($slug, substr($known, 0, $size));

                if ($distance < $bestDistance) {
                    $bestDistance = $distance;
                    $best = mb_substr($original, 0, $size);
                }
            }
        }

        return $best;
    }

    /**
     * @return array<string, string>
     */
    private function vocabulary(): array
    {
        return Cache::remember(self::VOCABULARY, now()->addDay(), fn (): array => Product::query()->visible()->toBase()->distinct()->pluck('products.name')
            ->concat(Brand::query()->pluck('name'))
            ->flatMap(fn (string $name): array => preg_split('/[^\pL\pN]+/u', $name, flags: PREG_SPLIT_NO_EMPTY) ?: [])
            ->mapWithKeys(fn (string $word): array => [Str::slug($word) => mb_strtolower(strtr($word, ['İ' => 'i', 'I' => 'ı']))])
            ->filter(fn (string $word, string|int $slug): bool => strlen((string) $slug) >= 3 && ! is_numeric($slug))
            ->all());
    }

    private function usesSearchEngine(): bool
    {
        return ! in_array(config('scout.driver'), ['database', null], true);
    }
}
