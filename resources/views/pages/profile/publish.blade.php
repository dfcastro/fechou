<?php

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\BrazilianCityService;
use App\Support\BrazilianInput;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Divulgar meus serviços | Negozia')] class extends Component
{
    use WithFileUploads;
    public string $state = '';

    public string $city = '';

    public string $whatsapp = '';

    public string $categoryId = '';

    /** @var list<string> */
    public array $additionalCategoryIds = [];

    public array $serviceIds = [];

    public string $description = '';

    public $profilePhoto = null;

    public array $portfolioUploads = [];

    public bool $published = false;

    public string $publicUrl = '';

    public function mount(): void
    {
        $business = Auth::user()?->business;

        if (! $business || ! $business->onboarding_completed_at) {
            $this->redirectRoute('onboarding', navigate: true);

            return;
        }

        $this->state = $business->state ?? '';
        $this->city = $business->city ?? '';
        $this->whatsapp = $business->whatsapp ?? '';
        $this->description = $business->public_description ?? '';

        $selectedServices = $business->services()
            ->where('services.active', true)
            ->orderBy('services.sort_order')
            ->get(['services.id', 'services.service_category_id']);

        $firstService = $selectedServices->first();
        $this->categoryId = (string) (
            $business->primary_service_category_id
                ?: $firstService?->service_category_id
                ?: ''
        );

        $this->additionalCategoryIds = $selectedServices
            ->pluck('service_category_id')
            ->unique()
            ->filter(fn ($id) => (string) $id !== $this->categoryId)
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();

        $this->serviceIds = $selectedServices
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();

        $this->published = Business::query()
            ->whereKey($business->id)
            ->publiclyListed()
            ->exists();

        if ($this->published) {
            $this->publicUrl = route('marketplace.show', $business->public_slug);
        }
    }

    #[Computed]
    public function states(): array
    {
        return app(BrazilianCityService::class)->states();
    }

    #[Computed]
    public function availableCities(): array
    {
        return app(BrazilianCityService::class)->cities($this->state);
    }

    public function updatedState(): void
    {
        $this->city = '';
        unset($this->availableCities);
    }

    #[Computed]
    public function portfolioPhotos()
    {
        $business = Auth::user()?->business;

        return $business ? $business->portfolioPhotos()->get() : collect();
    }

    #[Computed]
    public function descriptionExample(): string
    {
        $category = $this->categories->firstWhere('id', (int) $this->categoryId);
        $name = Str::lower((string) $category?->name);

        if (str_contains($name, 'móve') || str_contains($name, 'marcen')) {
            return 'Ex.: Trabalho com montagem e instalação de móveis, com atendimento em domicílio e cuidado nos acabamentos.';
        }

        if (str_contains($name, 'elétr') || str_contains($name, 'eletr')) {
            return 'Ex.: Faço instalações e reparos elétricos residenciais, com atendimento na cidade e região.';
        }

        if (str_contains($name, 'limpeza') || str_contains($name, 'faxina')) {
            return 'Ex.: Ofereço limpeza residencial e comercial, com atendimento mediante agendamento.';
        }

        if (str_contains($name, 'reforma') || str_contains($name, 'constru')) {
            return 'Ex.: Realizo pequenos reparos e reformas, com atenção aos detalhes e ao acabamento.';
        }

        return 'Ex.: Atendo clientes da região com serviços de qualidade. Conte brevemente o que você faz e onde atende.';
    }

    public function updatedProfilePhoto(): void
    {
        $this->validateOnly('profilePhoto', [
            'profilePhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
    }

    public function updatedPortfolioUploads(): void
    {
        $this->validateOnly('portfolioUploads', [
            'portfolioUploads' => ['array', 'max:5'],
            'portfolioUploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
    }

    public function removeProfilePhoto(): void
    {
        $business = Auth::user()?->business;
        abort_unless($business && $business->onboarding_completed_at, 403);

        $path = $business->profile_photo_path;
        if ($path) {
            $business->update(['profile_photo_path' => null]);
            Storage::disk('public')->delete($path);
        }

        $this->profilePhoto = null;
    }

    public function removePortfolioPhoto(int $photoId): void
    {
        $business = Auth::user()?->business;
        abort_unless($business && $business->onboarding_completed_at, 403);

        $photo = $business->portfolioPhotos()->whereKey($photoId)->firstOrFail();
        $path = $photo->path;
        $photo->delete();
        Storage::disk('public')->delete($path);
        unset($this->portfolioPhotos);
    }

    #[Computed]
    public function categories()
    {
        return ServiceCategory::query()
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /** @return list<int> */
    private function selectedCategoryIds(): array
    {
        return array_values(array_unique(array_filter(array_map(
            'intval',
            array_merge([$this->categoryId], $this->additionalCategoryIds)
        ))));
    }

    #[Computed]
    public function selectedServiceCategories()
    {
        $ids = $this->selectedCategoryIds();

        if ($ids === []) {
            return collect();
        }

        $categories = ServiceCategory::query()
            ->whereIn('id', $ids)
            ->where('active', true)
            ->with(['services' => fn ($query) => $query
                ->where('active', true)->orderBy('sort_order')->orderBy('name')])
            ->get();

        return $categories->sortBy(fn ($category) => array_search($category->id, $ids, true))
            ->values();
    }

    private function pruneServices(): void
    {
        $this->serviceIds = Service::query()
            ->whereIn('id', array_map('intval', $this->serviceIds))
            ->whereIn('service_category_id', $this->selectedCategoryIds())
            ->where('active', true)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        unset($this->selectedServiceCategories);
    }

    public function updatedCategoryId(): void
    {
        $this->additionalCategoryIds = array_values(array_filter(
            $this->additionalCategoryIds,
            fn ($id) => $id !== $this->categoryId
        ));

        $this->pruneServices();
    }

    public function updatedAdditionalCategoryIds(): void
    {
        $this->pruneServices();
    }

    public function save(): void
    {
        $business = Auth::user()?->business;

        abort_unless($business && $business->onboarding_completed_at, 403);

        $validated = $this->validate([
            'state' => ['required', Rule::in(array_keys($this->states))],
            'city' => ['required', Rule::in($this->availableCities)],
            'whatsapp' => ['required', 'string', 'max:30'],
            'categoryId' => [
                'required',
                'integer',
                Rule::exists('service_categories', 'id')->where('active', true),
            ],
            'additionalCategoryIds' => ['array', 'max:5'],
            'additionalCategoryIds.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('service_categories', 'id')->where('active', true),
            ],
            'serviceIds' => ['required', 'array', 'min:1', 'max:30'],
            'serviceIds.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('services', 'id')
                    ->whereIn('service_category_id', $this->selectedCategoryIds())
                    ->where('active', true),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'profilePhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'portfolioUploads' => ['array', 'max:5'],
            'portfolioUploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'state.required' => 'Escolha o estado onde você atende.',
            'state.in' => 'Selecione uma UF válida.',
            'city.required' => 'Escolha a cidade onde você presta serviços.',
            'city.in' => 'Selecione uma cidade válida da UF escolhida.',
            'whatsapp.required' => 'Informe o WhatsApp para receber contatos.',
            'categoryId.required' => 'Escolha a categoria de serviços.',
            'serviceIds.required' => 'Selecione pelo menos um serviço.',
            'serviceIds.min' => 'Selecione pelo menos um serviço.',
            'serviceIds.*.exists' => 'Selecione apenas serviços ativos das categorias escolhidas.',
            'additionalCategoryIds.max' => 'Selecione até cinco áreas adicionais.',
            'serviceIds.max' => 'Selecione até trinta serviços.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['serviceIds'])));

        if (in_array($validated['categoryId'], $validated['additionalCategoryIds'], false)) {
            $this->addError('additionalCategoryIds', 'A categoria principal já está selecionada.');

            return;
        }

        $services = Service::query()
            ->whereIn('id', $ids)
            ->whereIn('service_category_id', $this->selectedCategoryIds())
            ->where('active', true)
            ->whereHas('category', fn ($query) => $query->where('active', true))
            ->orderBy('sort_order')
            ->get();

        if ($services->count() !== count($ids)) {
            $this->addError('serviceIds', 'Selecione apenas serviços válidos das categorias escolhidas.');

            return;
        }

        // Usa a mesma regra da tela "Minha empresa", mantendo o link antigo.
        $slug = $business->public_slug;
        if (blank($slug)) {
            $slug = (Str::slug($business->name) ?: 'empresa').'-'.$business->id;
        }

        // A galeria é opcional e limitada a cinco trabalhos por profissional.
        $uploads = $validated['portfolioUploads'] ?? [];
        if ($business->portfolioPhotos()->count() + count($uploads) > 5) {
            $this->addError('portfolioUploads', 'Você pode divulgar até cinco fotos de trabalhos.');

            return;
        }

        $existingPortfolioCount = $business->portfolioPhotos()->count();
        $oldProfilePath = $business->profile_photo_path;
        $newProfilePath = null;
        $newPortfolioPaths = [];

        try {
            if ($this->profilePhoto) {
                $newProfilePath = $this->profilePhoto->store('business-profile-photos/'.$business->id, 'public');
            }

            foreach ($uploads as $upload) {
                $newPortfolioPaths[] = $upload->store('business-portfolios/'.$business->id, 'public');
            }

            DB::transaction(function () use ($business, $validated, $services, $slug, $newProfilePath, $newPortfolioPaths, $existingPortfolioCount): void {
                $business->update([
                    'state' => $validated['state'],
                    'city' => $validated['city'],
                    'whatsapp' => BrazilianInput::phone($validated['whatsapp']),
                    'public_description' => trim($validated['description'] ?? '') ?: null,
                    'public_services' => $services->pluck('name')->implode(', '),
                    'primary_service_category_id' => (int) $validated['categoryId'],
                    'public_slug' => $slug,
                    'public_profile_enabled' => true,
                    'profile_photo_path' => $newProfilePath ?? $business->profile_photo_path,
                ]);

                $business->services()->sync($services->pluck('id')->all());

                foreach ($newPortfolioPaths as $index => $photoPath) {
                    $business->portfolioPhotos()->create([
                        'path' => $photoPath,
                        'sort_order' => $existingPortfolioCount + $index,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete(array_filter([$newProfilePath, ...$newPortfolioPaths]));
            throw $exception;
        }

        if ($newProfilePath && $oldProfilePath) {
            Storage::disk('public')->delete($oldProfilePath);
        }

        $this->reset('profilePhoto', 'portfolioUploads');
        unset($this->portfolioPhotos);

        $this->published = true;
        $this->publicUrl = route('marketplace.show', $slug);

        session()->flash('success', 'Seu perfil foi publicado! Compartilhe o link com seus clientes.');
    }
};
?>

<div class="mx-auto w-full max-w-3xl space-y-6">
    <header class="relative overflow-hidden rounded-3xl bg-zinc-950 px-6 py-8 text-white shadow-lg shadow-emerald-950/10 sm:px-8">
        <div class="pointer-events-none absolute -right-20 -top-24 size-64 rounded-full bg-emerald-600/20 blur-3xl"></div>
        <div class="relative">
            <p class="inline-flex rounded-full border border-emerald-400/30 bg-emerald-500/10 px-3 py-1 text-xs font-bold tracking-wide text-emerald-300">
                Sua vitrine gratuita no NegoZia
            </p>
            <h1 class="mt-4 text-2xl font-bold tracking-tight sm:text-3xl">
                {{ $published ? 'Personalize sua vitrine profissional' : 'Mostre seu trabalho para novos clientes' }}
            </h1>
            <p class="mt-3 max-w-2xl text-sm leading-6 text-zinc-300">
                Escolha seus serviços, informe onde atende e, se quiser, adicione uma foto e imagens dos seus trabalhos.
                Seu perfil pode ser publicado mesmo sem fotos ou apresentação.
            </p>
        </div>
    </header>

    @if ($published)
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 dark:border-emerald-900 dark:bg-emerald-950/30">
            <p class="font-semibold text-emerald-900 dark:text-emerald-200">Perfil publicado com sucesso!</p>
            <p class="mt-1 text-sm text-emerald-900/80 dark:text-emerald-200/80">
                Seu perfil já está disponível para quem procura serviços na sua cidade.
            </p>
            <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"
                class="mt-3 inline-flex items-center text-sm font-semibold text-emerald-700 underline dark:text-emerald-400">
                Ver meu perfil público ↗
            </a>
        </section>
    @endif

    <form wire:submit="save" class="space-y-6 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-7 dark:border-zinc-800 dark:bg-zinc-900">
        <div class="space-y-1">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Dados do seu perfil</h2>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                O perfil publicado exibirá seu nome profissional, cidade, serviços e WhatsApp de contato.
            </p>
            <p class="mt-2 text-xs leading-5 text-zinc-600 dark:text-zinc-300">
                Nome exibido atualmente: <strong>{{ auth()->user()?->business?->name }}</strong>.
                Para corrigir maiúsculas, minúsculas ou o nome da empresa,
                <a href="{{ route('settings.business') }}" wire:navigate
                    class="font-semibold text-emerald-700 underline dark:text-emerald-400">
                    edite o nome em Minha empresa
                </a>.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-1">
                <label for="profile-state" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">
                    Estado (UF)
                </label>
                <select id="profile-state" wire:model.live="state" autocomplete="address-level1"
                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    <option value="">Selecione a UF</option>
                    @foreach ($this->states as $uf => $stateName)
                        <option value="{{ $uf }}">{{ $uf }} — {{ $stateName }}</option>
                    @endforeach
                </select>
                @error('state') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="profile-city" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">
                    Cidade onde atende
                </label>
                <select id="profile-city" wire:model="city" autocomplete="address-level2" wire:key="profile-city-{{ $state }}"
                    @disabled($state === '' || $this->availableCities === [])
                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    <option value="">Selecione a cidade</option>
                    @foreach ($this->availableCities as $cityName)
                        <option value="{{ $cityName }}">{{ $cityName }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400" wire:loading wire:target="state">Carregando municípios...</p>
                @if ($state !== '' && $this->availableCities === [])
                    <p class="mt-1 text-xs text-amber-700 dark:text-amber-400">
                        Não foi possível carregar os municípios. Tente escolher a UF novamente.
                    </p>
                @endif
                @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="profile-whatsapp" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">
                WhatsApp para receber contatos
            </label>
            <input id="profile-whatsapp" type="tel" wire:model="whatsapp"
                placeholder="(33) 99999-9999" autocomplete="tel"
                data-negozia-mask="phone" maxlength="15"
                class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2.5 text-sm text-zinc-900 focus:border-emerald-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
            @error('whatsapp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-4 rounded-2xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div>
                <label for="profile-category" class="mb-1.5 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                    Área principal de atuação
                </label>
                <select id="profile-category" wire:model.live="categoryId"
                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    <option value="">Escolha a especialidade principal</option>
                    @foreach ($this->categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                    A área principal define as cores e a ilustração da sua vitrine.
                </p>
                @error('categoryId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            @if ($categoryId)
                <details class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-3 dark:border-emerald-900 dark:bg-emerald-950/20"
                    @if ($additionalCategoryIds !== []) open @endif>
                    <summary class="cursor-pointer text-sm font-semibold text-emerald-800 dark:text-emerald-300">
                        Adicionar outras áreas de atuação (opcional)
                    </summary>
                    <p class="mt-2 text-xs text-zinc-600 dark:text-zinc-400">
                        Selecione até cinco outras áreas. Os serviços escolhidos ficam todos no mesmo perfil.
                    </p>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($this->categories as $category)
                            @continue((string) $category->id === $categoryId)
                            <label wire:key="extra-category-{{ $category->id }}"
                                class="flex cursor-pointer items-center gap-2 rounded-lg bg-white px-3 py-2 text-sm text-zinc-800 dark:bg-zinc-900 dark:text-zinc-200">
                                <input type="checkbox" wire:model.live="additionalCategoryIds" value="{{ $category->id }}"
                                    class="rounded border-zinc-300 text-emerald-600 focus:ring-emerald-500">
                                {{ $category->name }}
                            </label>
                        @endforeach
                    </div>
                </details>
                @error('additionalCategoryIds') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('additionalCategoryIds.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            @endif

            <div class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">Serviços que você oferece</h2>
                    <span class="text-xs text-zinc-500">{{ count($serviceIds) }} selecionado(s)</span>
                </div>
                @forelse ($this->selectedServiceCategories as $category)
                    <fieldset wire:key="selected-group-{{ $category->id }}" class="space-y-2">
                        <legend class="text-sm font-semibold text-emerald-700 dark:text-emerald-400">{{ $category->name }}</legend>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($category->services as $service)
                                <label wire:key="service-{{ $service->id }}"
                                    class="flex cursor-pointer items-start gap-2 rounded-lg border border-zinc-200 p-3 text-sm text-zinc-800 hover:border-emerald-300 dark:border-zinc-700 dark:text-zinc-200">
                                    <input type="checkbox" wire:model="serviceIds" value="{{ $service->id }}"
                                        class="mt-1 rounded border-zinc-300 text-emerald-600 focus:ring-emerald-500">
                                    <span>{{ $service->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @empty
                    <p class="rounded-xl bg-zinc-50 p-4 text-sm text-zinc-500 dark:bg-zinc-950 dark:text-zinc-400">
                        Escolha uma área principal para visualizar os serviços.
                    </p>
                @endforelse
                @error('serviceIds') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('serviceIds.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <section class="space-y-4 rounded-2xl border border-zinc-200 bg-zinc-50/60 p-4 dark:border-zinc-700 dark:bg-zinc-950/40">
            <div>
                <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Dê uma identidade ao seu perfil</h2>
                <p class="mt-1 text-xs leading-5 text-zinc-600 dark:text-zinc-400">
                    Essas imagens aparecem na vitrine, não nos PDFs de propostas. Não é necessário contratar o plano Pro.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-[112px_1fr] sm:items-center">
                <div class="flex size-24 items-center justify-center overflow-hidden rounded-3xl border border-emerald-200 bg-white text-3xl font-bold text-emerald-700 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    @if ($profilePhoto && in_array(strtolower($profilePhoto->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true))
                        <img src="{{ $profilePhoto->temporaryUrl() }}" alt="Prévia da foto de perfil" class="h-full w-full object-cover">
                    @elseif (auth()->user()?->business?->profile_photo_path)
                        <img src="{{ asset('storage/'.auth()->user()->business->profile_photo_path) }}" alt="Foto atual do perfil" class="h-full w-full object-cover">
                    @else
                        {{ mb_strtoupper(mb_substr(auth()->user()?->business?->name ?? 'N', 0, 1)) }}
                    @endif
                </div>
                <div class="space-y-2">
                    <label for="profile-photo" class="block text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                        Foto do profissional <span class="font-normal text-zinc-500">(opcional)</span>
                    </label>
                    <input id="profile-photo" type="file" wire:model="profilePhoto"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full max-w-full text-xs text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100 dark:text-zinc-300">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        JPG, PNG ou WebP, até 3 MB. Use uma foto em que o cliente consiga reconhecer você ou sua equipe.
                    </p>
                    @error('profilePhoto') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @if (auth()->user()?->business?->profile_photo_path)
                        <button type="button" wire:click="removeProfilePhoto"
                            wire:confirm="Deseja remover a foto do seu perfil?"
                            class="text-xs font-semibold text-red-600 underline">
                            Remover foto atual
                        </button>
                    @endif
                </div>
            </div>

            <div class="border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <label for="portfolio-photos" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                    Fotos dos trabalhos realizados <span class="font-normal text-zinc-500">(opcional)</span>
                </label>
                <p class="mt-1 text-xs leading-5 text-zinc-600 dark:text-zinc-400">
                    Você pode mostrar até 5 trabalhos. Escolha fotos próprias ou que tenha autorização para divulgar.
                </p>
                <input id="portfolio-photos" type="file" multiple wire:model="portfolioUploads"
                    accept="image/jpeg,image/png,image/webp"
                    class="mt-3 block w-full text-xs text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100 dark:text-zinc-300">
                <p class="mt-1 text-xs text-zinc-500">Máximo de 3 MB por imagem; até 5 fotos no total.</p>
                @error('portfolioUploads') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                @error('portfolioUploads.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <p wire:loading wire:target="profilePhoto,portfolioUploads" class="mt-2 text-xs text-emerald-700">
                    Carregando imagens...
                </p>

                @if ($this->portfolioPhotos->isNotEmpty() || count($portfolioUploads) > 0)
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($this->portfolioPhotos as $existingPhoto)
                            <div wire:key="portfolio-existing-{{ $existingPhoto->id }}" class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                                <img src="{{ asset('storage/'.$existingPhoto->path) }}"
                                    alt="Foto de trabalho já publicada" class="aspect-[4/3] w-full object-cover">
                                <button type="button" wire:click="removePortfolioPhoto({{ $existingPhoto->id }})"
                                    wire:confirm="Remover esta foto do seu portfólio?"
                                    class="w-full p-2 text-xs font-semibold text-red-600 hover:underline">
                                    Remover foto
                                </button>
                            </div>
                        @endforeach
                        @foreach ($portfolioUploads as $index => $upload)
                            @continue(!in_array(strtolower($upload->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true))
                            <div wire:key="portfolio-new-{{ $index }}" class="overflow-hidden rounded-xl border border-emerald-200 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-950/30">
                                <img src="{{ $upload->temporaryUrl() }}" alt="Prévia da foto de trabalho" class="aspect-[4/3] w-full object-cover">
                                <p class="p-2 text-center text-xs font-medium text-emerald-700 dark:text-emerald-300">Nova foto — ainda não salva</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <div>
            <label for="profile-description" class="mb-1.5 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                Conte um pouco sobre seu trabalho <span class="font-normal text-zinc-500">(opcional)</span>
            </label>
            <p class="mb-2 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                Diga quais serviços realiza, onde atende e o que considera importante no seu trabalho.
                Não precisa ser um texto longo.
            </p>
            <textarea id="profile-description" rows="4" wire:model="description" maxlength="1000"
                placeholder="{{ $this->descriptionExample }}"
                class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2.5 text-sm text-zinc-900 focus:border-emerald-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"></textarea>
            @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <p class="rounded-lg bg-zinc-50 p-3 text-xs leading-5 text-zinc-600 dark:bg-zinc-950 dark:text-zinc-300">
            Ao publicar, você torna visíveis no catálogo os dados de contato e serviços do seu perfil.
            É possível desativar essa divulgação depois em <strong>Minha empresa</strong>.
        </p>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60">
                <span wire:loading.remove wire:target="save">
                    {{ $published ? 'Salvar alterações' : 'Publicar meu perfil gratuitamente' }}
                </span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
            <a href="{{ route('dashboard') }}" wire:navigate
                class="inline-flex justify-center rounded-lg border border-zinc-200 px-4 py-3 text-sm font-semibold text-zinc-700 dark:border-zinc-700 dark:text-zinc-200">
                Voltar ao dashboard
            </a>
        </div>
    </form>

    <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">
        Quer preparar orçamentos profissionais? <a href="{{ route('quotes.create') }}" wire:navigate class="font-semibold text-emerald-700 underline dark:text-emerald-400">Criar uma proposta</a>
    </p>
</div>
