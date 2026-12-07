<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\LocalServicePages;
use Illuminate\View\View;

class LocalServicesController extends Controller
{
    public function __invoke(
        string $categoria,
        string $uf,
        string $cidade,
        LocalServicePages $localPages
    ): View {
        $page = $localPages->find($categoria, $uf, $cidade);
        abort_unless($page, 404);

        $businesses = Business::query()
            ->publiclyListed()
            ->where('state', $page['uf'])
            ->where('city', $page['city'])
            ->whereHas('services', fn ($services) => $services
                ->where('active', true)
                ->whereHas('category', fn ($categories) => $categories
                    ->where('active', true)
                    ->where('slug', $page['category_slug'])))
            ->with([
                'services.category',
                'primaryServiceCategory',
                'portfolioPhotos',
            ])
            ->orderBy('name')
            ->paginate(12);

        abort_if($businesses->total() === 0, 404);

        $serviceNames = $businesses->getCollection()
            ->flatMap(fn (Business $business) => $business->services
                ->filter(fn ($service) => $service->active
                    && $service->category?->active
                    && $service->category->slug === $page['category_slug'])
                ->pluck('name'))
            ->unique(fn ($name) => mb_strtolower($name))
            ->sort()
            ->values();

        return view('marketplace.local', compact(
            'page',
            'businesses',
            'serviceNames',
            'localPages'
        ));
    }
}
