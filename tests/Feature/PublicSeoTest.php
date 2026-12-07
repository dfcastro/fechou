<?php

namespace Tests\Feature;

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_home_has_canonical_social_metadata_and_brand_icon(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('rel="canonical" href="'.route('home').'"', false)
            ->assertSee('property="og:site_name" content="NegoZia"', false)
            ->assertSee('name="twitter:card" content="summary"', false)
            ->assertSee('rel="icon" href="'.asset('favicon.svg').'"', false)
            ->assertSee('application/ld+json', false);
    }

    public function test_business_landing_has_search_focused_metadata(): void
    {
        $this->get(route('for-businesses'))
            ->assertOk()
            ->assertSee('Sistema de Orçamentos e Propostas Comerciais | NegoZia')
            ->assertSee('rel="canonical" href="'.route('for-businesses').'"', false)
            ->assertSee('name="description"', false);
    }

    public function test_public_profile_uses_its_own_canonical_url(): void
    {
        $business = Business::factory()->create([
            'name' => 'Oficina Central',
            'public_profile_enabled' => true,
            'public_slug' => 'oficina-central',
            'city' => 'Almenara',
            'public_services' => 'Manutenção',
        ]);

        $this->get(route('marketplace.show', $business->public_slug))
            ->assertOk()
            ->assertSee('rel="canonical" href="'.route('marketplace.show', $business->public_slug).'"', false);
    }

    public function test_public_profile_emphasizes_real_service_city_and_uf_for_local_search(): void
    {
        $business = Business::factory()->create([
            'name' => 'Montador do Vale',
            'public_profile_enabled' => true,
            'public_slug' => 'montador-do-vale',
            'city' => 'Almenara',
            'state' => 'MG',
            'public_services' => 'Montagem de móveis, Reparos',
            'public_description' => 'Montagem de guarda-roupas e armários sob agendamento.',
        ]);

        $response = $this->get(route('marketplace.show', $business->public_slug));

        $response->assertOk()
            ->assertSee('<title>Montagem de móveis em Almenara / MG | Montador do Vale - NegoZia</title>', false)
            ->assertSee('Montagem de móveis em Almenara / MG com Montador do Vale.')
            ->assertSee('rel="canonical" href="'.route('marketplace.show', $business->public_slug).'"', false);

        preg_match_all(
            '#<script type="application/ld\\+json">(.*?)</script>#s',
            $response->getContent(),
            $matches
        );

        $this->assertCount(2, $matches[1]);

        $profileJson = json_decode($matches[1][1], true, 512, JSON_THROW_ON_ERROR);
        $service = $profileJson['@graph'][0];
        $breadcrumbs = $profileJson['@graph'][1];

        $this->assertSame('Service', $service['@type']);
        $this->assertSame('Montagem de móveis', $service['name']);
        $this->assertSame('Montador do Vale', $service['provider']['name']);
        $this->assertSame('Almenara, MG, Brasil', $service['areaServed']['name']);
        $this->assertSame(['Montagem de móveis', 'Reparos'], $service['serviceType']);
        $this->assertSame('BreadcrumbList', $breadcrumbs['@type']);
        $this->assertCount(3, $breadcrumbs['itemListElement']);
        $this->assertArrayNotHasKey('aggregateRating', $service);
    }

    public function test_profile_without_a_specific_service_does_not_invent_one(): void
    {
        $business = Business::factory()->create([
            'name' => 'Empresa Genérica',
            'public_profile_enabled' => true,
            'public_slug' => 'empresa-generica',
            'city' => 'Almenara',
            'state' => 'MG',
            'public_services' => 'Serviços diversos',
        ]);

        $this->get(route('marketplace.show', $business->public_slug))
            ->assertOk()
            ->assertSee('Serviços diversos em Almenara / MG | Empresa Genérica - NegoZia')
            ->assertDontSee('5 estrelas');
    }

    public function test_brand_assets_are_present(): void
    {
        $this->assertFileExists(public_path('favicon.svg'));
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));
        $this->assertFileExists(public_path('icon-192.png'));
        $this->assertFileExists(public_path('site.webmanifest'));
        $this->assertSame(
            pack('C8', 137, 80, 78, 71, 13, 10, 26, 10),
            substr(file_get_contents(public_path('icon-192.png')), 0, 8)
        );
        $this->assertIsArray(
            json_decode(file_get_contents(public_path('site.webmanifest')), true)
        );
        $this->assertStringStartsWith(
            pack('C4', 0, 0, 1, 0),
            file_get_contents(public_path('favicon.ico'))
        );
    }
}
