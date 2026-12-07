@extends('layouts.marketplace')

@section('title', 'Profissionais de '.$page['category_name'].' em '.$page['city'].' / '.$page['uf'].' | NegoZia')
@section('description', 'Encontre profissionais de '.$page['category_name'].' em '.$page['city'].' / '.$page['uf'].'. Veja os serviços publicados e fale diretamente com quem atende a região.')

@push('seo-jsonld')
@php
    $localPageUrl = $localPages->url($page);
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'NegoZia', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Encontrar profissionais', 'item' => route('marketplace.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $page['category_name'].' em '.$page['city'], 'item' => $localPageUrl],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
<section class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
    <div class="mx-auto max-w-7xl px-5 py-12 sm:px-6 lg:px-8">
        <nav aria-label="Navegação" class="flex flex-wrap items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
            <a href="{{ route('home') }}" class="hover:text-emerald-700">Início</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('marketplace.index') }}" class="hover:text-emerald-700">Profissionais</a>
            <span aria-hidden="true">/</span>
            <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $page['category_name'] }} em {{ $page['city'] }}</span>
        </nav>

        <div class="mt-8 max-w-3xl">
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">Profissionais da sua região</p>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">
                Profissionais de {{ $page['category_name'] }} em {{ $page['city'] }} / {{ $page['uf'] }}
            </h1>
            <p class="mt-4 text-sm leading-7 text-zinc-600 dark:text-zinc-300 sm:text-base">
                Conheça profissionais que publicaram serviços desta área em {{ $page['city'] }}.
                Confira o que oferecem em seus perfis e entre em contato diretamente para confirmar atendimento, disponibilidade e valores.
            </p>
        </div>

        @if ($serviceNames->isNotEmpty())
            <section class="mt-8" aria-label="Serviços disponíveis nesta área">
                <h2 class="text-sm font-bold text-zinc-950 dark:text-white">Serviços divulgados em {{ $page['city'] }}</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($serviceNames as $serviceName)
                        <span class="rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                            {{ $serviceName }}
                        </span>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</section>

<section class="bg-zinc-50 py-12 dark:bg-zinc-950">
    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-bold text-zinc-950 dark:text-white">
                {{ $businesses->total() }} {{ $businesses->total() === 1 ? 'profissional disponível' : 'profissionais disponíveis' }}
            </h2>
            <a href="{{ route('marketplace.index', ['categoria' => $page['category_slug'], 'cidade' => $page['uf'].'|'.$page['city']]) }}"
                class="text-sm font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                Ver na busca geral
            </a>
        </div>

        <div class="mt-7 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($businesses as $business)
                @php
                    $primaryCategory = $business->primaryServiceCategory
                        ?? $business->services->first()?->category;
                    $theme = \App\Support\MarketplaceCategoryTheme::for($primaryCategory?->slug);
                    $workPhoto = $business->portfolioPhotos->first();
                    $visibleServices = $business->services
                        ->filter(fn ($service) => $service->active && $service->category?->slug === $page['category_slug'])
                        ->pluck('name')
                        ->values();
                @endphp
                <article class="group flex min-w-0 flex-col overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm transition hover:border-emerald-200 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="relative h-36 overflow-hidden"
                        style="background: linear-gradient(125deg, {{ $theme['from'] }}, {{ $theme['to'] }});">
                        @if ($workPhoto)
                            <img src="{{ asset('storage/'.$workPhoto->path) }}"
                                alt="Foto de trabalho publicada por {{ $business->name }}"
                                loading="lazy" class="h-full w-full object-cover">
                        @else
                            @include('marketplace.partials.category-banner-art', ['theme' => $theme])
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col px-5 pb-5">
                        <div class="-mt-7 relative z-10 flex size-16 items-center justify-center overflow-hidden rounded-2xl border-4 border-white bg-emerald-50 text-xl font-bold text-emerald-700 shadow-sm dark:border-zinc-900 dark:bg-emerald-950 dark:text-emerald-300">
                            @if ($business->profile_photo_path)
                                <img src="{{ asset('storage/'.$business->profile_photo_path) }}" alt="Foto de {{ $business->name }}" loading="lazy" class="h-full w-full object-cover">
                            @elseif ($business->logo_path)
                                <img src="{{ asset('storage/'.$business->logo_path) }}" alt="Logo de {{ $business->name }}" loading="lazy" class="h-full w-full object-contain p-1">
                            @else
                                {{ mb_strtoupper(mb_substr($business->name, 0, 1)) }}
                            @endif
                        </div>
                        <h3 class="mt-4 line-clamp-2 break-words text-lg font-bold text-zinc-950 dark:text-white">
                            <a href="{{ route('marketplace.show', $business->public_slug) }}" class="hover:text-emerald-700 dark:hover:text-emerald-400">
                                {{ $business->name }}
                            </a>
                        </h3>
                        <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">
                            {{ $business->city }} / {{ $business->state }}
                        </p>

                        @if ($business->public_description)
                            <p class="mt-4 line-clamp-3 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                                {{ $business->public_description }}
                            </p>
                        @endif

                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($visibleServices->take(3) as $serviceName)
                                <span class="rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    {{ $serviceName }}
                                </span>
                            @endforeach
                        </div>
                        <a href="{{ route('marketplace.show', $business->public_slug) }}"
                            class="mt-auto inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800 transition hover:bg-emerald-600 hover:text-white dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-300 dark:hover:bg-emerald-700 dark:hover:text-white"
                            style="margin-top: 24px;">
                            Ver perfil e serviços <span aria-hidden="true" class="ml-2">→</span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($businesses->hasPages())
            <div class="mt-8">{{ $businesses->links() }}</div>
        @endif
    </div>
</section>
@endsection
