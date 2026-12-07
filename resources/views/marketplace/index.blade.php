@extends('layouts.marketplace')

@section('title', 'Encontre profissionais e serviços | NegoZia')

@section(
    'description',
    'Encontre profissionais e empresas por serviço, categoria e cidade. Conheça os trabalhos realizados e entre em contato diretamente pelo NegoZia.'
)

@section('content')

@php
    $hasSearchFilters = filled($service) || filled($city) || filled($category);
    $signupUrl = auth()->check() ? route('profile.publish') : route('register');
@endphp

{{-- BUSCA PRINCIPAL --}}
<section class="relative isolate overflow-hidden border-b border-emerald-100 bg-white dark:border-zinc-800 dark:bg-zinc-950">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0">
        <div class="absolute -right-36 -top-44 size-[28rem] rounded-full bg-emerald-100/70 blur-3xl dark:bg-emerald-900/20"></div>
        <div class="absolute -left-40 bottom-0 size-96 rounded-full bg-teal-50 blur-3xl dark:bg-teal-950/20"></div>
    </div>

    <div class="relative mx-auto max-w-7xl px-5 pb-10 pt-11 sm:px-6 sm:pb-14 sm:pt-14 lg:px-8">
        <div class="max-w-3xl">
            <p class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold tracking-wide text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300">
                <span class="size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                Profissionais e serviços na sua cidade
            </p>

            <h1 class="mt-5 text-3xl font-extrabold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-5xl">
                Encontre o profissional
                <span class="text-emerald-600 dark:text-emerald-400">certo para você.</span>
            </h1>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-zinc-600 dark:text-zinc-300 sm:text-base">
                Pesquise o que precisa, conheça os serviços disponíveis e fale diretamente com quem pode atender você.
            </p>
        </div>

        <form action="{{ route('marketplace.index') }}" method="GET"
            role="search" aria-label="Buscar profissionais"
            class="mt-8 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 shadow-xl shadow-zinc-950/5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-5 md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_auto] md:items-end">
            <div class="min-w-0">
                <label for="marketplace-service" class="mb-2 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">
                    Qual serviço você procura?
                </label>
                <div class="relative">
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="10.8" cy="10.8" r="7" />
                        <path stroke-linecap="round" d="m16 16 5 5" />
                    </svg>
                    <input id="marketplace-service" type="search" name="servico"
                        value="{{ $service }}" placeholder="Ex.: montagem de móveis, eletricista"
                        class="w-full rounded-xl border border-zinc-200 bg-zinc-50 py-3.5 pl-11 pr-4 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                </div>
            </div>

            <div class="min-w-0">
                <label for="marketplace-city" class="mb-2 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">
                    Em qual cidade?
                </label>
                <div class="relative">
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s6-4.35 6-11a6 6 0 0 0-12 0c0 6.65 6 11 6 11Z" />
                        <circle cx="12" cy="10" r="2" />
                    </svg>
                    <select id="marketplace-city" name="cidade"
                        class="w-full appearance-none rounded-xl border border-zinc-200 bg-zinc-50 py-3.5 pl-11 pr-9 text-sm text-zinc-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                        <option value="">Todas as cidades</option>
                        @foreach ($publicCities as $place)
                            <option value="{{ $place['value'] }}" @selected($city === $place['value'])>
                                {{ $place['label'] }}
                            </option>
                        @endforeach
                        @if ($city !== '' && !collect($publicCities)->contains('value', $city))
                            <option value="{{ $city }}" selected>{{ $city }}</option>
                        @endif
                    </select>
                    <svg aria-hidden="true" class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-zinc-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                    </svg>
                </div>
            </div>

            @if ($category !== '')
                <input type="hidden" name="categoria" value="{{ $category }}">
            @endif

            <button type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500">
                <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7" />
                    <path stroke-linecap="round" d="m16 16 5 5" />
                </svg>
                Buscar
            </button>
        </form>
    </div>
</section>

{{-- FILTROS DE CATEGORIA --}}
@if ($categories->isNotEmpty())
    <section class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950" aria-labelledby="category-filters-heading">
        <div class="mx-auto max-w-7xl px-5 py-6 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="category-filters-heading" class="text-sm font-bold text-zinc-950 dark:text-white">
                        Explore por categoria
                    </h2>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                        Somente categorias com profissionais publicados.
                    </p>
                </div>
                @if ($hasSearchFilters)
                    <a href="{{ route('marketplace.index') }}"
                        class="inline-flex shrink-0 items-center text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                        Limpar todos os filtros
                    </a>
                @endif
            </div>

            <nav aria-label="Filtrar profissionais por categoria" class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('marketplace.index', array_filter(['servico' => $service, 'cidade' => $city], fn ($value) => $value !== '')) }}"
                    @class([
                        'inline-flex items-center rounded-full border px-4 py-2 text-sm font-semibold transition',
                        'border-emerald-600 bg-emerald-600 text-white' => $category === '',
                        'border-zinc-200 bg-zinc-50 text-zinc-700 hover:border-emerald-300 hover:bg-emerald-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-emerald-950/30' => $category !== '',
                    ])
                    @if ($category === '') aria-current="true" @endif>
                    Todas as categorias
                </a>
                @foreach ($categories as $categoryItem)
                    <a href="{{ route('marketplace.index', array_filter(['servico' => $service, 'cidade' => $city, 'categoria' => $categoryItem->slug], fn ($value) => $value !== '')) }}"
                        @class([
                            'inline-flex items-center rounded-full border px-4 py-2 text-sm font-semibold transition',
                            'border-emerald-600 bg-emerald-600 text-white' => $category === $categoryItem->slug,
                            'border-zinc-200 bg-zinc-50 text-zinc-700 hover:border-emerald-300 hover:bg-emerald-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-emerald-950/30' => $category !== $categoryItem->slug,
                        ])
                        @if ($category === $categoryItem->slug) aria-current="true" @endif>
                        {{ $categoryItem->name }}
                    </a>
                @endforeach
            </nav>
        </div>
    </section>
@endif

{{-- LINKS LOCAIS REAIS: somente áreas com profissionais publicados --}}
@if ($localCategoryPages->isNotEmpty())
    <section class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950"
        aria-labelledby="local-pages-title">
        <div class="mx-auto max-w-7xl px-5 py-6 sm:px-6 lg:px-8">
            <h2 id="local-pages-title" class="text-sm font-bold text-zinc-950 dark:text-white">
                Encontre serviços por cidade
            </h2>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                Localidades e categorias com profissionais realmente disponíveis no catálogo.
            </p>
            <nav aria-label="Serviços disponíveis por cidade" class="mt-3 flex flex-wrap gap-2">
                @foreach ($localCategoryPages->take(12) as $localPage)
                    <a href="{{ route('marketplace.local', ['categoria' => $localPage['category_slug'], 'uf' => strtolower($localPage['uf']), 'cidade' => $localPage['city_slug']]) }}"
                        class="inline-flex rounded-full border border-emerald-200 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-800 transition hover:border-emerald-500 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-zinc-900 dark:text-emerald-300">
                        {{ $localPage['category_name'] }} em {{ $localPage['city'] }} / {{ $localPage['uf'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    </section>
@endif

{{-- RESULTADOS --}}
<section class="bg-zinc-50 py-10 dark:bg-zinc-950 sm:py-12">
    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">
                    Resultados da busca
                </p>
                <h2 class="mt-1 text-xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-2xl">
                    Profissionais encontrados
                </h2>
                @if ($activeCategoryName)
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        Categoria: {{ $activeCategoryName }}
                    </p>
                @endif
            </div>
            <p class="rounded-full border border-zinc-200 bg-white px-4 py-2 text-xs font-semibold text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">
                {{ $businesses->total() }}
                {{ $businesses->total() === 1 ? 'empresa encontrada' : 'empresas encontradas' }}
            </p>
        </div>

        @if ($businesses->isEmpty())
            <div class="mt-7 rounded-3xl border border-dashed border-zinc-300 bg-white px-6 py-12 text-center shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:py-16">
                <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400">
                    <svg aria-hidden="true" class="size-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                        <circle cx="10.8" cy="10.8" r="7" />
                        <path stroke-linecap="round" d="m16 16 5 5" />
                        <path stroke-linecap="round" d="M8.5 11h4.5" />
                    </svg>
                </div>
                <h3 class="mt-5 text-lg font-bold text-zinc-950 dark:text-white">
                    Nenhum profissional encontrado nesta busca
                </h3>
                <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                    Tente pesquisar outro serviço ou ampliar a região. Novos profissionais podem aparecer conforme publicarem seus perfis.
                </p>
                <a href="{{ route('marketplace.index') }}"
                    class="mt-5 inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700">
                    Ver todos os profissionais
                </a>
            </div>
        @else
            <div @class([
                'mt-7 grid items-stretch gap-5 sm:grid-cols-2',
                'xl:grid-cols-2' => $businesses->total() === 1,
                'xl:grid-cols-3' => $businesses->total() !== 1,
            ])>
                @foreach ($businesses as $business)
                    @php
                        $workPhoto = $business->portfolioPhotos->first();
                        $serviceNames = $business->services
                            ->where('active', true)
                            ->pluck('name')
                            ->merge(
                                $business->public_services
                                    ? array_map('trim', explode(',', $business->public_services))
                                    : []
                            )
                            ->filter(fn ($name) => filled($name))
                            ->unique(fn ($name) => mb_strtolower($name))
                            ->values();
                        $primaryCategory = $business->primaryServiceCategory
                            ?? $business->services->first()?->category;
                        $categoryName = $primaryCategory?->name;
                        $otherCategories = $business->services
                            ->filter(fn ($service) => $service->active && $service->category?->active)
                            ->pluck('category')
                            ->filter()
                            ->unique('id')
                            ->reject(fn ($cat) => $cat->id === $primaryCategory?->id)
                            ->values();
                        $theme = \App\Support\MarketplaceCategoryTheme::for($primaryCategory?->slug);
                    @endphp

                    <article class="group flex min-w-0 flex-col overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:border-emerald-200 hover:shadow-xl hover:shadow-emerald-950/5 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-emerald-900">
                        <div class="relative h-36 overflow-hidden sm:h-40"
                            style="background: linear-gradient(125deg, {{ $theme['from'] }}, {{ $theme['to'] }});">
                            @if ($workPhoto)
                                <a href="{{ route('marketplace.show', $business->public_slug) }}"
                                    class="block h-full w-full" aria-label="Ver trabalhos de {{ $business->name }}">
                                    <img src="{{ asset('storage/'.$workPhoto->path) }}"
                                        alt="Exemplo de trabalho de {{ $business->name }}"
                                        loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
                                    <span class="absolute inset-0 bg-gradient-to-t from-zinc-950/35 via-transparent to-transparent" aria-hidden="true"></span>
                                </a>
                            @else
                                @include('marketplace.partials.category-banner-art', ['theme' => $theme])
                                <span class="absolute left-5 top-5 inline-flex max-w-[calc(100%-2.5rem)] items-center gap-1.5 rounded-full border border-white/20 bg-black/15 px-3 py-1.5 text-xs font-medium text-white">
                                    <svg aria-hidden="true" class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s6-4.35 6-11a6 6 0 0 0-12 0c0 6.65 6 11 6 11Z" />
                                        <circle cx="12" cy="10" r="2" />
                                    </svg>
                                    <span class="truncate">Serviços em {{ $business->city }}</span>
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col px-5 pb-5">
                            <div class="-mt-7 flex items-end justify-between gap-3">
                                <div class="relative z-10 flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-4 border-white bg-emerald-50 text-xl font-bold text-emerald-700 shadow-sm dark:border-zinc-900 dark:bg-emerald-950 dark:text-emerald-300">
                                    @if ($business->profile_photo_path)
                                        <img src="{{ asset('storage/'.$business->profile_photo_path) }}"
                                            alt="Foto de {{ $business->name }}" loading="lazy" class="h-full w-full object-cover">
                                    @elseif ($business->logo_path)
                                        <img src="{{ asset('storage/'.$business->logo_path) }}"
                                            alt="Logo de {{ $business->name }}" loading="lazy" class="h-full w-full object-contain p-1">
                                    @else
                                        {{ mb_strtoupper(mb_substr($business->name, 0, 1)) }}
                                    @endif
                                </div>
                                @if ($categoryName)
                                    <span class="mb-1 max-w-[65%] truncate rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                        {{ $categoryName }}
                                    </span>
                                @endif
                            </div>

                            <h3 class="mt-4 line-clamp-2 min-h-7 break-words text-lg font-bold tracking-tight text-zinc-950 dark:text-white">
                                <a href="{{ route('marketplace.show', $business->public_slug) }}" class="hover:text-emerald-700 dark:hover:text-emerald-400">
                                    {{ $business->name }}
                                </a>
                            </h3>

                            <p class="mt-1 flex items-center gap-1.5 text-sm text-zinc-500 dark:text-zinc-400">
                                <svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s6-4.35 6-11a6 6 0 0 0-12 0c0 6.65 6 11 6 11Z" />
                                    <circle cx="12" cy="10" r="2" />
                                </svg>
                                {{ $business->city }}@if ($business->state) / {{ $business->state }}@endif
                            </p>
                            @if ($otherCategories->isNotEmpty())
                                <p class="mt-2 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                                    Também atua em:
                                    @foreach ($otherCategories->take(2) as $otherCategory)
                                        <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ $otherCategory->name }}</span>@if (! $loop->last), @endif
                                    @endforeach
                                    @if ($otherCategories->count() > 2)
                                        e mais {{ $otherCategories->count() - 2 }}
                                    @endif
                                </p>
                            @endif

                            @if ($business->public_description)
                                <p class="mt-4 line-clamp-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                                    {{ $business->public_description }}
                                </p>
                            @else
                                <p class="mt-4 line-clamp-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                                    Conheça os serviços oferecidos e fale diretamente com o profissional.
                                </p>
                            @endif

                            @if ($serviceNames->isNotEmpty())
                                <div class="mt-4 flex flex-wrap gap-2">
                                    @foreach ($serviceNames->take(3) as $serviceName)
                                        <span class="rounded-lg border border-emerald-100 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900/40 dark:bg-emerald-950/30 dark:text-emerald-300">
                                            {{ $serviceName }}
                                        </span>
                                    @endforeach
                                    @if ($serviceNames->count() > 3)
                                        <span class="self-center text-xs font-medium text-zinc-500">
                                            +{{ $serviceNames->count() - 3 }}
                                        </span>
                                    @endif
                                </div>
                            @endif

                            <div class="mt-auto pt-6">
                                <a href="{{ route('marketplace.show', $business->public_slug) }}"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800 transition hover:border-emerald-600 hover:bg-emerald-600 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500 dark:border-emerald-900 dark:bg-emerald-950/35 dark:text-emerald-300 dark:hover:bg-emerald-700 dark:hover:text-white">
                                    Ver perfil e serviços
                                    <span aria-hidden="true" class="transition group-hover:translate-x-0.5">→</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach

                {{-- Com poucos resultados, aproveitamos o espaço sem simular empresas. --}}
                @if ($businesses->total() <= 2)
                    <aside class="flex min-h-72 flex-col justify-between overflow-hidden rounded-3xl border border-emerald-900/20 bg-zinc-950 p-6 text-white sm:p-7" aria-label="Convite para prestadores de serviços">
                        <div>
                            <div class="flex size-11 items-center justify-center rounded-2xl border border-emerald-400/20 bg-emerald-500/15 text-emerald-300">
                                <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 21V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v16M3 21h18M7 8h5M7 12h5M7 16h5M16 9h3a2 2 0 0 1 2 2v10" />
                                </svg>
                            </div>
                            <p class="mt-6 text-xs font-bold uppercase tracking-widest text-emerald-300">
                                Você presta serviços?
                            </p>
                            <h3 class="mt-2 text-xl font-bold leading-tight">
                                Seu trabalho também pode aparecer aqui.
                            </h3>
                            <p class="mt-3 text-sm leading-6 text-zinc-300">
                                Crie seu perfil gratuito, apresente seus serviços e compartilhe sua vitrine com possíveis clientes.
                            </p>
                        </div>
                        <a href="{{ $signupUrl }}"
                            class="mt-6 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-400">
                            Divulgar meus serviços
                            <span aria-hidden="true">→</span>
                        </a>
                    </aside>
                @endif
            </div>

            @if ($businesses->hasPages())
                <div class="mt-8">
                    {{ $businesses->links() }}
                </div>
            @endif
        @endif

        @if ($businesses->isEmpty() || $businesses->total() > 2)
            <aside class="mt-10 flex flex-col items-start justify-between gap-5 rounded-3xl border border-emerald-200 bg-emerald-50 p-6 dark:border-emerald-900/50 dark:bg-emerald-950/20 sm:flex-row sm:items-center sm:p-8">
                <div class="max-w-xl">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                        Para quem presta serviços
                    </p>
                    <h3 class="mt-2 text-lg font-bold text-zinc-950 dark:text-white sm:text-xl">
                        Quer divulgar seu trabalho no NegoZia?
                    </h3>
                    <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                        Publique seu perfil profissional gratuitamente para que as pessoas conheçam seus serviços.
                    </p>
                </div>
                <a href="{{ $signupUrl }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-700">
                    Divulgar meus serviços
                    <span aria-hidden="true">→</span>
                </a>
            </aside>
        @endif
    </div>
</section>

@endsection
