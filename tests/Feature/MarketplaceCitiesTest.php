<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Services\BrazilianCityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceCitiesTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $name, string $city, ?string $state, bool $published = true): Business
    {
        return Business::factory()->create([
            'name' => $name,
            'city' => $city,
            'state' => $state,
            'public_profile_enabled' => $published,
            'public_slug' => str($name)->slug()->toString(),
            'public_services' => 'Instalação e manutenção',
        ]);
    }

    public function test_city_filters_offer_only_places_with_published_profiles(): void
    {
        $this->listing('Empresa Almenara', 'Almenara', 'MG');
        $this->listing('Empresa BH', 'Belo Horizonte', 'MG');
        $this->listing('Empresa Não Publicada', 'Rio de Janeiro', 'RJ', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Almenara — MG')
            ->assertSee('Belo Horizonte — MG')
            ->assertDontSee('Rio de Janeiro — RJ');

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Almenara — MG')
            ->assertSee('Belo Horizonte — MG')
            ->assertDontSee('Rio de Janeiro — RJ');
    }

    public function test_filter_matches_selected_city_and_state_exactly(): void
    {
        $this->listing('Empresa MG', 'Almenara', 'MG');
        $this->listing('Empresa BA', 'Almenara', 'BA');
        $this->listing('Empresa BH', 'Belo Horizonte', 'MG');

        $this->get(route('marketplace.index', ['cidade' => 'MG|Almenara']))
            ->assertOk()
            ->assertSee('Empresa MG')
            ->assertDontSee('Empresa BA')
            ->assertDontSee('Empresa BH');
    }

    public function test_legacy_city_only_queries_remain_supported(): void
    {
        $this->listing('Empresa do Interior', 'Almenara', 'MG');

        $this->get(route('marketplace.index', ['cidade' => 'Almenara']))
            ->assertOk()
            ->assertSee('Empresa do Interior');

        $this->get(route('marketplace.index', ['cidade' => 'Almen']))
            ->assertOk()
            ->assertSee('Empresa do Interior');
    }

    public function test_city_list_is_cached_and_invalid_uf_is_ignored(): void
    {
        Cache::forget('ibge_municipios_uf_MG_v1');

        Http::fake([
            'servicodados.ibge.gov.br/*' => Http::response([
                ['nome' => 'Belo Horizonte'],
                ['nome' => 'Almenara'],
                ['nome' => 'Almenara'],
            ]),
        ]);

        $cities = app(BrazilianCityService::class);

        $this->assertSame([], $cities->cities('XX'));
        $this->assertSame(['Almenara', 'Belo Horizonte'], $cities->cities('MG'));
        $this->assertSame(['Almenara', 'Belo Horizonte'], $cities->cities('MG'));

        Http::assertSentCount(1);
    }
}
