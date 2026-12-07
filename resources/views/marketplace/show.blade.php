@extends('layouts.marketplace')

@php
    $seoLocation = $business->city.($business->state ? ' / '.$business->state : '');
    $seoPrimaryService = trim((string) (
        $business->services->first(
            fn ($service) => $service->active
                && $service->service_category_id === $business->primary_service_category_id
        )?->name
        ?? $business->services->firstWhere('active', true)?->name
        ?? (explode(',', (string) $business->public_services)[0] ?? '')
    ));
    $seoTitle = $seoPrimaryService !== ''
        ? $seoPrimaryService.' em '.$seoLocation.' | '.$business->name.' - NegoZia'
        : $business->name.' em '.$seoLocation.' | NegoZia';
    $seoIntro = $seoPrimaryService !== ''
        ? $seoPrimaryService.' em '.$seoLocation.' com '.$business->name.'. '
        : 'Conheça '.$business->name.' em '.$seoLocation.'. ';
    $seoSummary = \Illuminate\Support\Str::limit(
        $seoIntro.(
            $business->public_description
                ?: 'Veja os serviços divulgados e entre em contato diretamente pelo NegoZia.'
        ),
        155
    );

    $publicProfileUrl = route('marketplace.show', $business->public_slug);
    $seoServices = $business->services
        ->where('active', true)
        ->pluck('name')
        ->merge(
            $business->public_services
                ? array_map('trim', explode(',', $business->public_services))
                : []
        )
        ->filter(fn ($name) => filled($name))
        ->unique(fn ($name) => mb_strtolower($name))
        ->values()
        ->all();
    $serviceArea = $business->city.($business->state ? ', '.$business->state : '').', Brasil';

    $localProfileSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Service',
                '@id' => $publicProfileUrl.'#services',
                'name' => $seoPrimaryService ?: 'Serviços de '.$business->name,
                'serviceType' => $seoServices,
                'url' => $publicProfileUrl,
                'provider' => [
                    '@type' => 'Organization',
                    'name' => $business->name,
                    'url' => $publicProfileUrl,
                ],
                'areaServed' => [
                    '@type' => 'Place',
                    'name' => $serviceArea,
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $publicProfileUrl.'#breadcrumb',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Início',
                        'item' => route('home'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'Encontrar profissionais',
                        'item' => route('marketplace.index'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $business->name,
                        'item' => $publicProfileUrl,
                    ],
                ],
            ],
        ],
    ];
@endphp

@section('title', $seoTitle)
@section('description', $seoSummary)

@push('seo-jsonld')
<script type="application/ld+json">{!! json_encode($localProfileSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')

@php
    // Use the curated service relationship, falling back to legacy profile data.
    // This preserves existing profiles while preventing duplicated service labels.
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

    $serviceCount = $serviceNames->count();
    $primaryCategory = $business->primaryServiceCategory
        ?? $business->services->first()?->category;
    $otherCategories = $business->services
        ->filter(fn ($service) => $service->active && $service->category?->active)
        ->pluck('category')
        ->filter()
        ->unique('id')
        ->reject(fn ($cat) => $cat->id === $primaryCategory?->id)
        ->values();
    $theme = \App\Support\MarketplaceCategoryTheme::for($primaryCategory?->slug);
    $whatsappUrl = $business->publicWhatsAppUrl();

    $profileUrl = route('marketplace.show', $business->public_slug);
    $shareUrl = 'https://wa.me/?text=' . rawurlencode(
        'Conheça os serviços de ' . $business->name . ' no NegoZia: ' . $profileUrl
    );
@endphp

{{-- PROFILE HERO --}}
<section class="relative isolate overflow-hidden bg-zinc-950 text-white"
    style="background: linear-gradient(125deg, {{ $theme['from'] }}, {{ $theme['to'] }});">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -right-32 -top-40 size-[30rem] rounded-full bg-white/10 blur-3xl"></div>
        <div class="absolute -bottom-56 left-1/4 size-[28rem] rounded-full bg-black/15 blur-3xl"></div>
        <div class="absolute inset-0 bg-gradient-to-br from-zinc-950/50 via-zinc-950/25 to-zinc-950/70"></div>
        <div class="absolute -right-28 top-12 hidden size-96 rounded-full border border-white/10 lg:block"></div>
        <div class="absolute -right-6 top-24 hidden size-72 rounded-full border border-white/10 lg:block"></div>
    </div>

    <div class="relative mx-auto max-w-6xl px-5 pb-12 pt-7 sm:px-6 sm:pb-16 lg:px-8">
        <nav aria-label="Navegação do perfil" class="flex flex-wrap items-center gap-2 text-sm text-emerald-100/75">
            <a href="{{ route('marketplace.index') }}" class="transition hover:text-white">
                Encontrar profissionais
            </a>
            <span aria-hidden="true">/</span>
            <span class="font-medium text-white">Perfil profissional</span>
        </nav>

        <div class="mt-10 flex flex-col gap-6 sm:flex-row sm:items-start sm:gap-7">
            <div class="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-3xl border border-white/15 bg-white text-emerald-700 shadow-2xl shadow-emerald-950/30 sm:size-28">
                @if ($business->profile_photo_path)
                    <img
                        src="{{ asset('storage/'.$business->profile_photo_path) }}"
                        alt="Foto do profissional {{ $business->name }}"
                        class="h-full w-full object-cover"
                    >
                @elseif ($business->logo_path)
                    <img
                        src="{{ asset('storage/' . $business->logo_path) }}"
                        alt="Logo de {{ $business->name }}"
                        class="h-full w-full object-contain p-3"
                    >
                @else
                    <span class="text-5xl font-bold tracking-tight">
                        {{ mb_strtoupper(mb_substr($business->name, 0, 1)) }}
                    </span>
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <p class="inline-flex items-center gap-2 rounded-full border border-emerald-400/25 bg-emerald-400/10 px-3 py-1 text-xs font-semibold tracking-wide text-emerald-200">
                    <span class="size-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
                    Profissional no NegoZia
                </p>

                <h1 class="mt-4 break-words text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">
                    {{ $business->name }}
                </h1>

                <p class="mt-4 inline-flex flex-wrap items-center gap-2 text-sm text-zinc-200 sm:text-base">
                    <svg aria-hidden="true" class="size-5 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s6-4.35 6-11a6 6 0 0 0-12 0c0 6.65 6 11 6 11Z" />
                        <circle cx="12" cy="10" r="2" />
                    </svg>
                    {{ $business->city }}@if ($business->state) / {{ $business->state }}@endif
                    @if ($business->province)
                        <span class="text-zinc-500" aria-hidden="true">·</span>
                        {{ $business->province }}
                    @endif
                </p>

                @if ($serviceCount > 0)
                    <p class="mt-3 text-sm font-medium text-emerald-200">
                        {{ $serviceCount }} {{ $serviceCount === 1 ? 'serviço divulgado' : 'serviços divulgados' }}
                    </p>
                @endif

                @if ($primaryCategory || $otherCategories->isNotEmpty())
                    <div class="mt-4 flex flex-wrap items-center gap-2" aria-label="Especialidades profissionais">
                        @if ($primaryCategory)
                            <span class="rounded-full border border-white/30 bg-white/15 px-3 py-1.5 text-xs font-semibold text-white">
                                Área principal: {{ $primaryCategory->name }}
                            </span>
                        @endif
                        @foreach ($otherCategories as $otherCategory)
                            <span class="rounded-full border border-white/15 bg-black/15 px-3 py-1.5 text-xs font-medium text-white">
                                {{ $otherCategory->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                @if ($business->public_description)
                    <p class="mt-5 max-w-2xl text-sm leading-7 text-zinc-200 sm:text-base">
                        {{ \Illuminate\Support\Str::limit($business->public_description, 175) }}
                    </p>
                @else
                    <p class="mt-5 max-w-xl text-sm leading-7 text-zinc-300 sm:text-base">
                        Conheça os serviços oferecidos e fale diretamente com o profissional.
                    </p>
                @endif

                @if ($whatsappUrl)
                    <form method="POST" action="{{ route('marketplace.contact.whatsapp', $business->public_slug) }}"
                        target="_blank" class="mt-6">
                        @csrf
                        <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-emerald-950/30 transition hover:bg-emerald-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-300 sm:w-auto">
                        <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M20.52 3.48A11.86 11.86 0 0 0 12.08 0C5.53 0 .2 5.33.2 11.88c0 2.09.55 4.14 1.6 5.94L.1 24l6.34-1.66a11.81 11.81 0 0 0 5.64 1.44h.01c6.54 0 11.87-5.33 11.87-11.88 0-3.17-1.24-6.15-3.44-8.42Zm-8.44 18.3a9.78 9.78 0 0 1-4.99-1.36l-.36-.21-3.75.98 1-3.65-.24-.38a9.83 9.83 0 1 1 8.34 4.62Zm5.39-7.36c-.29-.15-1.73-.85-2-.95-.27-.1-.47-.14-.67.15-.2.29-.76.95-.93 1.15-.17.19-.34.22-.63.07-.29-.14-1.23-.45-2.34-1.44-.87-.77-1.45-1.72-1.62-2.01-.17-.29-.02-.45.13-.6.13-.13.29-.34.44-.51.14-.17.19-.29.29-.48.1-.2.05-.37-.03-.51-.07-.14-.66-1.59-.91-2.17-.24-.57-.48-.49-.66-.5h-.56c-.19 0-.5.07-.76.36s-1 1-1 2.44 1.03 2.83 1.17 3.02c.15.19 2.03 3.1 4.91 4.35.68.29 1.2.47 1.61.6.68.22 1.3.19 1.79.12.54-.08 1.73-.71 1.98-1.4.24-.68.24-1.27.17-1.4-.07-.12-.27-.19-.56-.34Z" />
                        </svg>
                            Conversar pelo WhatsApp
                            <span aria-hidden="true">↗</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- SERVICES AND CONTACT --}}
<section class="min-h-[25rem] bg-zinc-50 py-10 dark:bg-zinc-950 sm:py-14">
    <div class="mx-auto grid max-w-6xl items-start gap-7 px-5 sm:px-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:px-8">
        <div class="min-w-0 space-y-7">
            <article class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="border-b border-zinc-100 px-6 py-5 dark:border-zinc-800 sm:px-7">
                    <p class="text-xs font-bold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">O que faz</p>
                    <h2 class="mt-1 text-xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-2xl">
                        Serviços oferecidos
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                        Conheça os serviços divulgados por {{ $business->name }}.
                    </p>
                </div>

                <div class="grid gap-3 p-5 sm:grid-cols-2 sm:p-7">
                    @foreach ($serviceNames as $serviceItem)
                        <div class="flex min-h-20 items-center gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 px-4 py-4 dark:border-emerald-900/50 dark:bg-emerald-950/20">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-700 shadow-sm dark:bg-emerald-950 dark:text-emerald-400">
                                <svg aria-hidden="true" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                </svg>
                            </span>
                            <span class="text-sm font-semibold leading-6 text-zinc-900 dark:text-zinc-100">
                                {{ $serviceItem }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </article>

            @if ($business->portfolioPhotos->isNotEmpty())
                <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900" aria-labelledby="portfolio-title">
                    <div class="border-b border-zinc-100 px-6 py-5 dark:border-zinc-800 sm:px-7">
                        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">Portfólio</p>
                        <h2 id="portfolio-title" class="mt-1 text-xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-2xl">
                            Trabalhos realizados
                        </h2>
                        <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                            Fotos compartilhadas pelo próprio profissional.
                        </p>
                    </div>
                    <div class="grid gap-3 p-5 sm:grid-cols-2 sm:p-7">
                        @foreach ($business->portfolioPhotos as $index => $portfolioPhoto)
                            <a href="{{ asset('storage/'.$portfolioPhoto->path) }}"
                                target="_blank" rel="noopener noreferrer"
                                class="group block overflow-hidden rounded-2xl border border-zinc-200 bg-zinc-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500 dark:border-zinc-700 dark:bg-zinc-950">
                                <img src="{{ asset('storage/'.$portfolioPhoto->path) }}"
                                    alt="Trabalho realizado por {{ $business->name }}, foto {{ $index + 1 }}"
                                    loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-300 group-hover:scale-[1.025]">
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($business->public_description)
                <article class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-7">
                    <p class="text-xs font-bold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">Apresentação</p>
                    <h2 class="mt-1 text-xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-2xl">
                        Sobre o profissional
                    </h2>
                    <p class="mt-4 whitespace-pre-line break-words text-sm leading-7 text-zinc-600 dark:text-zinc-300 sm:text-base">{{ $business->public_description }}</p>
                </article>
            @endif

            <div class="flex flex-col gap-4 rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-center sm:justify-between sm:p-7">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-zinc-950 dark:text-white">
                        Conhece alguém procurando esse serviço?
                    </h2>
                    <p class="mt-1 text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                        Compartilhe este perfil para ajudar outras pessoas a encontrar o profissional.
                    </p>
                </div>
                <a href="{{ $shareUrl }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-emerald-200 px-5 py-3 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-900 dark:text-emerald-300 dark:hover:bg-emerald-950/30">
                    Compartilhar perfil
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>

        <aside aria-label="Informações de contato">
            <div class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-lg shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900 lg:sticky lg:top-24">
                <div class="border-b border-zinc-100 bg-gradient-to-br from-emerald-50 to-white px-6 py-6 dark:border-zinc-800 dark:from-emerald-950/30 dark:to-zinc-900">
                    <div class="flex size-11 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                        <svg aria-hidden="true" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 11.5a8 8 0 0 1-8 8 8.8 8.8 0 0 1-4-.9L3 20.5 4.5 16A8 8 0 1 1 20 11.5Z"/>
                        </svg>
                    </div>
                    <h2 class="mt-4 text-lg font-bold text-zinc-950 dark:text-white">Entre em contato</h2>
                    <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                        Fale diretamente com {{ $business->name }} para combinar os detalhes do serviço.
                    </p>
                </div>

                <div class="space-y-4 px-6 py-6">
                    @if ($whatsappUrl)
                        <form method="POST" action="{{ route('marketplace.contact.whatsapp', $business->public_slug) }}"
                            target="_blank">
                            @csrf
                            <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3.5 text-center text-sm font-bold text-white transition hover:bg-emerald-700">
                                Chamar no WhatsApp
                                <span aria-hidden="true">↗</span>
                            </button>
                        </form>
                    @endif

                    @if ($business->phone)
                        <div class="border-b border-zinc-100 pb-4 dark:border-zinc-800">
                            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">Telefone</p>
                            <a href="tel:{{ preg_replace('/\D+/', '', $business->phone) }}"
                                class="mt-1 block text-sm font-semibold text-zinc-800 hover:text-emerald-700 dark:text-zinc-200 dark:hover:text-emerald-400">
                                {{ $business->publicPhoneDisplay() }}
                            </a>
                        </div>
                    @endif

                    @if ($business->email)
                        <div class="border-b border-zinc-100 pb-4 dark:border-zinc-800">
                            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">E-mail</p>
                            <a href="mailto:{{ $business->email }}"
                                class="mt-1 block break-all text-sm font-medium text-zinc-700 hover:text-emerald-700 dark:text-zinc-200 dark:hover:text-emerald-400">
                                {{ $business->email }}
                            </a>
                        </div>
                    @endif

                    <div class="flex items-start gap-2 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                        <svg aria-hidden="true" class="mt-0.5 size-4 shrink-0 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" d="M12 11v5m0-8h.01"/>
                        </svg>
                        <span>
                            Este perfil é publicado pelo próprio profissional.
                            Combine diretamente condições, valores e disponibilidade antes de contratar.
                        </span>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</section>

@endsection
