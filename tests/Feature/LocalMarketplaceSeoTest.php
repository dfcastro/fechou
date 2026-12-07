<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\LocalServicePages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LocalMarketplaceSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('seo:sitemap:v2');
    }

    private function service(string $categoryName, string $categorySlug, string $serviceName, string $serviceSlug): Service
    {
        $category = ServiceCategory::create([
            'name' => $categoryName,
            'slug' => $categorySlug,
            'active' => true,
            'sort_order' => 1,
        ]);

        return Service::create([
            'service_category_id' => $category->id,
            'name' => $serviceName,
            'slug' => $serviceSlug,
            'active' => true,
            'sort_order' => 1,
        ]);
    }

    private function business(string $name, string $slug, Service $service, string $city = 'Almenara', string $uf = 'MG', bool $published = true): Business
    {
        $business = Business::factory()->create([
            'name' => $name,
            'city' => $city,
            'state' => $uf,
            'public_slug' => $slug,
            'public_services' => $service->name,
            'public_profile_enabled' => $published,
            'primary_service_category_id' => $service->service_category_id,
        ]);

        $business->services()->attach($service->id);

        return $business;
    }

    public function test_real_local_category_page_has_title_canonical_services_and_public_profiles(): void
    {
        $service = $this->service('Tecnologia', 'tecnologia', 'Manutenção de computadores', 'manutencao-computadores');
        $business = $this->business('Oficina Vale', 'oficina-vale', $service);

        $url = route('marketplace.local', [
            'categoria' => 'tecnologia',
            'uf' => 'mg',
            'cidade' => 'almenara',
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('<title>Profissionais de Tecnologia em Almenara / MG | NegoZia</title>', false)
            ->assertSee('rel="canonical" href="'.$url.'"', false)
            ->assertSee('Manutenção de computadores')
            ->assertSee('Oficina Vale')
            ->assertSee(route('marketplace.show', $business->public_slug))
            ->assertSee('BreadcrumbList');

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee($url);
    }

    public function test_404_for_city_category_with_no_published_active_provider(): void
    {
        $service = $this->service('Construção', 'construcao', 'Construção e reforma', 'construcao-reforma');
        $this->business('Empresa Oculta', 'empresa-oculta', $service, published: false);

        $url = route('marketplace.local', ['categoria' => 'construcao', 'uf' => 'mg', 'cidade' => 'almenara']);

        $this->get($url)->assertNotFound();

        $this->get(route('sitemap'))->assertDontSee($url);
        $this->get(route('marketplace.index'))->assertDontSee($url);
    }

    public function test_never_lists_unpublished_business_or_website_only_legacy_categories(): void
    {
        $service = $this->service('Tecnologia', 'tecnologia', 'Redes Wi-Fi', 'redes-wifi');
        $this->business('Tecnologia Publicada', 'tec-publicada', $service);
        $this->business('Tecnologia Oculta', 'tec-oculta', $service, published: false);

        $url = route('marketplace.local', ['categoria' => 'tecnologia', 'uf' => 'mg', 'cidade' => 'almenara']);

        $this->get($url)
            ->assertOk()
            ->assertSee('Tecnologia Publicada')
            ->assertDontSee('Tecnologia Oculta');

        $this->get(route('sitemap'))
            ->assertSee('<loc>'.$url.'</loc>', false)
            ->assertDontSee('tec-oculta');
    }

    public function test_multicategory_provider_appears_on_two_valid_local_pages_and_shows_specialties(): void
    {
        $tech = $this->service('Tecnologia', 'tecnologia', 'Manutenção de computadores', 'manutencao-computadores');
        $security = $this->service('Segurança Eletrônica', 'seguranca-eletronica', 'Instalação de câmeras', 'instalacao-cameras');

        $business = $this->business('Tecnologia e Segurança', 'tecnologia-seguranca', $tech);
        $business->services()->attach($security->id);

        $techUrl = route('marketplace.local', ['categoria' => 'tecnologia', 'uf' => 'mg', 'cidade' => 'almenara']);
        $securityUrl = route('marketplace.local', ['categoria' => 'seguranca-eletronica', 'uf' => 'mg', 'cidade' => 'almenara']);

        $this->get($techUrl)->assertOk()->assertSee($business->name);
        $this->get($securityUrl)->assertOk()->assertSee($business->name);

        $this->get(route('marketplace.show', $business->public_slug))
            ->assertOk()
            ->assertSee('Área principal: Tecnologia')
            ->assertSee('Segurança Eletrônica');

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Também atua em:')
            ->assertSee('Segurança Eletrônica');

        $this->get(route('sitemap'))
            ->assertSee('<loc>'.$techUrl.'</loc>', false)
            ->assertSee('<loc>'.$securityUrl.'</loc>', false);

        $pages = app(LocalServicePages::class)->available();
        $this->assertCount(2, $pages);
    }

    public function test_similarly_named_cities_in_different_states_do_not_share_local_pages(): void
    {
        $service = $this->service('Manutenção', 'manutencao', 'Reparos', 'reparos');
        $this->business('Empresa de MG', 'empresa-mg', $service);
        $this->business('Empresa da BA', 'empresa-ba', $service, uf: 'BA');

        $this->get(route('marketplace.local', ['categoria' => 'manutencao', 'uf' => 'mg', 'cidade' => 'almenara']))
            ->assertOk()
            ->assertSee('Empresa de MG')
            ->assertDontSee('Empresa da BA');

        $this->get(route('marketplace.local', ['categoria' => 'manutencao', 'uf' => 'ba', 'cidade' => 'almenara']))
            ->assertOk()
            ->assertSee('Empresa da BA')
            ->assertDontSee('Empresa de MG');
    }

    public function test_original_capitalization_of_business_name_is_preserved(): void
    {
        $service = $this->service('Construção', 'construcao', 'Pedreiro', 'pedreiro');
        $business = $this->business('João da Silva EIRELI', 'joao-silva-eireli', $service);

        $this->get(route('marketplace.index'))->assertOk()->assertSee('João da Silva EIRELI');
        $this->get(route('marketplace.show', $business->public_slug))->assertOk()->assertSee('João da Silva EIRELI');
    }
}
