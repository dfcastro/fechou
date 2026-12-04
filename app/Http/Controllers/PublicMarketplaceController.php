<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\ServiceCategory;
use App\Services\BrazilianCityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicMarketplaceController extends Controller
{
    public function home(BrazilianCityService $cityService): View
    {
        $publicCities = $cityService->listedCities();

        $featuredBusinesses = Business::query()
            ->publiclyListed()
            ->with([
                'services.category',
                'portfolioPhotos',
            ])
            ->latest()
            ->limit(6)
            ->get();

        return view(
            'marketplace.home',
            compact(
                'featuredBusinesses',
                'publicCities',
                'category',
                'categories',
                'activeCategoryName'
            )
        );
    }

    public function index(
        Request $request,
        BrazilianCityService $cityService
    ): View {
        $service = trim(
            (string) $request->query(
                'servico',
                ''
            )
        );

        $city = trim(
            (string) $request->query(
                'cidade',
                ''
            )
        );
        $publicCities = $cityService->listedCities();

        $category = trim((string) $request->query('categoria', ''));

        // Exibimos somente categorias com ao menos um profissional
        // publicado. Assim, o usuário não navega por categorias vazias.
        $categories = ServiceCategory::query()
            ->where('active', true)
            ->whereHas('services', function ($query): void {
                $query
                    ->where('active', true)
                    ->whereHas('businesses', fn ($query) => $query->publiclyListed());
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $activeCategoryName = $categories->firstWhere('slug', $category)?->name;

        $uf = null;
        $cityName = $city;

        if (str_contains($city, '|')) {
            [$candidateUf, $candidateCity] = explode('|', $city, 2);
            $uf = $candidateUf;
            $cityName = $candidateCity;
        }


        $businesses = Business::query()
            ->publiclyListed()
            ->with([
                'services.category',
                'portfolioPhotos',
            ])
            ->when(
                $service !== '',
                function ($query) use ($service) {
                    $like = '%'.$service.'%';

                    $query->where(
                        function ($query) use ($like) {
                            $query
                                ->where(
                                    'businesses.name',
                                    'like',
                                    $like
                                )
                                ->orWhere(
                                    'public_services',
                                    'like',
                                    $like
                                )
                                ->orWhere(
                                    'public_description',
                                    'like',
                                    $like
                                )
                                ->orWhereHas(
                                    'services',
                                    function ($query) use ($like) {
                                        $query
                                            ->where(
                                                'services.name',
                                                'like',
                                                $like
                                            )
                                            ->orWhere(
                                                'services.slug',
                                                'like',
                                                $like
                                            )
                                            ->orWhere(
                                                'services.search_terms',
                                                'like',
                                                $like
                                            )
                                            ->orWhereHas(
                                                'category',
                                                function ($query) use ($like) {
                                                    $query
                                                        ->where(
                                                            'service_categories.name',
                                                            'like',
                                                            $like
                                                        )
                                                        ->orWhere(
                                                            'service_categories.slug',
                                                            'like',
                                                            $like
                                                        )
                                                        ->orWhere(
                                                            'service_categories.search_terms',
                                                            'like',
                                                            $like
                                                        );
                                                }
                                            );
                                    }
                                );
                        }
                    );
                }
            )
            ->when(
                $category !== '',
                fn ($query) => $query->whereHas(
                    'services',
                    fn ($services) => $services
                        ->where('active', true)
                        ->whereHas(
                            'category',
                            fn ($categories) => $categories
                                ->where('active', true)
                                ->where('slug', $category)
                        )
                )
            )
            ->when(
                $cityName !== '',
                function ($query) use ($cityName, $uf): void {
                    if ($uf === null) {
                        // Preserva links antigos que pesquisavam parte do nome.
                        $query->where('city', 'like', '%'.$cityName.'%');

                        return;
                    }

                    $query->where('city', $cityName);
                }
            )
            ->when(
                $uf !== null,
                fn ($query) => $query->where('state', $uf)
            )
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view(
            'marketplace.index',
            compact(
                'businesses',
                'service',
                'city',
                'publicCities'
            )
        );
    }

    public function show(
        string $slug
    ): View {
        $business = Business::query()
            ->publiclyListed()
            ->with([
                'services.category',
                'portfolioPhotos',
            ])
            ->where(
                'public_slug',
                $slug
            )
            ->firstOrFail();

        return view(
            'marketplace.show',
            compact('business')
        );
    }
}
