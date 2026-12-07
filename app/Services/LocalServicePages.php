<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class LocalServicePages
{
    /**
     * Pages are available only for combinations with real, public professionals
     * and at least one active service in an active category. No empty SEO pages.
     *
     * @return Collection<int, array{category_slug: string, category_name: string, city: string, uf: string, city_slug: string}>
     */
    public function available(): Collection
    {
        $pages = [];

        $businesses = Business::query()
            ->publiclyListed()
            ->whereNotNull('city')
            ->whereNotNull('state')
            ->with('services.category')
            ->get(['id', 'city', 'state']);

        foreach ($businesses as $business) {
            $city = trim((string) $business->city);
            $uf = strtoupper(trim((string) $business->state));
            $citySlug = Str::slug($city);

            if ($citySlug === '' || ! preg_match('/^[A-Z]{2}$/', $uf)) {
                continue;
            }

            foreach ($business->services as $service) {
                if (! $service->active || ! $service->category?->active) {
                    continue;
                }

                $category = $service->category;
                $key = implode('|', [$category->slug, $uf, $citySlug]);

                $pages[$key] ??= [
                    'category_slug' => $category->slug,
                    'category_name' => $category->name,
                    'city' => $city,
                    'uf' => $uf,
                    'city_slug' => $citySlug,
                ];
            }
        }

        return collect(array_values($pages))
            ->sortBy(fn (array $page): string => implode('|', [
                $page['city'],
                $page['uf'],
                $page['category_name'],
            ]))
            ->values();
    }

    /** @return array{category_slug: string, category_name: string, city: string, uf: string, city_slug: string}|null */
    public function find(string $categorySlug, string $uf, string $citySlug): ?array
    {
        return $this->available()->first(
            fn (array $page): bool => $page['category_slug'] === $categorySlug
                && strtolower($page['uf']) === $uf
                && $page['city_slug'] === $citySlug
        );
    }

    /** @param array{category_slug: string, category_name: string, city: string, uf: string, city_slug: string} $page */
    public function url(array $page): string
    {
        return route('marketplace.local', [
            'categoria' => $page['category_slug'],
            'uf' => strtolower($page['uf']),
            'cidade' => $page['city_slug'],
        ]);
    }
}
