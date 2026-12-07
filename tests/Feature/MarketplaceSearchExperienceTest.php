<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceSearchExperienceTest extends TestCase
{
    use RefreshDatabase;

    private function categoryWithService(string $name, string $slug, bool $active = true): array
    {
        $category = ServiceCategory::create([
            'name' => $name,
            'slug' => $slug,
            'search_terms' => $name,
            'sort_order' => 1,
            'active' => $active,
        ]);

        $service = Service::create([
            'service_category_id' => $category->id,
            'name' => 'Serviço '.$name,
            'slug' => 'servico-'.$slug,
            'search_terms' => $name,
            'sort_order' => 1,
            'active' => $active,
        ]);

        return [$category, $service];
    }

    private function businessWithService(string $name, Service $service, bool $published = true): Business
    {
        $business = Business::factory()->create([
            'name' => $name,
            'city' => 'Almenara',
            'state' => 'MG',
            'public_profile_enabled' => $published,
            'public_slug' => str($name)->slug()->toString(),
            'public_services' => $service->name,
        ]);

        $business->services()->attach($service->id);

        return $business;
    }

    public function test_redesigned_search_has_accessible_filters_and_real_provider_cta(): void
    {
        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Encontre profissionais')
            ->assertSee('Qual serviço você procura?')
            ->assertSee('Em qual cidade?')
            ->assertSee('Nenhum profissional encontrado nesta busca')
            ->assertSee('Divulgar meus serviços')
            ->assertSee('name="servico"', false)
            ->assertSee('name="cidade"', false)
            ->assertSee(route('register'));
    }

    public function test_search_shows_real_results_before_secondary_local_seo_links(): void
    {
        [, $service] = $this->categoryWithService('Tecnologia', 'tecnologia');
        $this->businessWithService('Oficina Local', $service);

        $response = $this->get(route('marketplace.index'));
        $response->assertOk()
            ->assertSee('Encontre profissionais')
            ->assertSee('Explore por categoria')
            ->assertSee('Oficina Local')
            ->assertSee('Encontre serviços por cidade');

        $html = $response->getContent();

        $this->assertLessThan(
            strpos($html, 'Encontre serviços por cidade'),
            strpos($html, 'Profissionais encontrados')
        );
        $this->assertLessThan(
            strpos($html, 'Profissionais encontrados'),
            strpos($html, 'Explore por categoria')
        );
        $this->assertSame(1, substr_count($html, 'Encontre serviços por cidade'));
    }

    public function test_category_chips_include_only_categories_with_published_professionals(): void
    {
        [$maintenance, $maintenanceService] = $this->categoryWithService('Manutenção', 'manutencao');
        [$electricity, $electricityService] = $this->categoryWithService('Elétrica', 'eletrica');
        [$inactive, $inactiveService] = $this->categoryWithService('Categoria Antiga', 'categoria-antiga', false);

        $this->businessWithService('Empresa Manutenção', $maintenanceService);
        $this->businessWithService('Empresa Oculta', $electricityService, false);
        $this->businessWithService('Empresa Inativa', $inactiveService);

        $response = $this->get(route('marketplace.index'));

        $response->assertOk()
            ->assertSee('Explore por categoria')
            ->assertSee('Manutenção')
            ->assertSee('categoria=manutencao')
            ->assertDontSee('categoria=eletrica')
            ->assertDontSee('categoria=categoria-antiga')
            ->assertDontSee('Empresa Oculta');

        $this->assertTrue($maintenance->active);
        $this->assertTrue($electricity->active);
        $this->assertFalse($inactive->active);
    }

    public function test_category_filter_shows_only_businesses_from_selected_category(): void
    {
        [, $maintenanceService] = $this->categoryWithService('Manutenção', 'manutencao');
        [, $electricityService] = $this->categoryWithService('Elétrica', 'eletrica');

        $this->businessWithService('Oficina Jardim', $maintenanceService);
        $this->businessWithService('Eletricista Central', $electricityService);

        $this->get(route('marketplace.index', ['categoria' => 'manutencao']))
            ->assertOk()
            ->assertSee('Oficina Jardim')
            ->assertSee('Categoria: Manutenção')
            ->assertDontSee('Eletricista Central')
            ->assertSee('Ver perfil e serviços');
    }

    public function test_category_links_preserve_existing_search_and_city(): void
    {
        [, $maintenanceService] = $this->categoryWithService('Manutenção', 'manutencao');
        $this->businessWithService('Montagem Local', $maintenanceService);

        $this->get(route('marketplace.index', [
            'servico' => 'Montagem',
            'cidade' => 'MG|Almenara',
        ]))
            ->assertOk()
            ->assertSee('servico=Montagem&amp;cidade=MG%7CAlmenara&amp;categoria=manutencao', false)
            ->assertSee('name="servico"', false)
            ->assertSee('Montagem Local');
    }

    public function test_category_search_can_be_combined_with_city_and_service(): void
    {
        [, $maintenanceService] = $this->categoryWithService('Manutenção', 'manutencao');
        [, $electricityService] = $this->categoryWithService('Elétrica', 'eletrica');

        $this->businessWithService('Montagem em Almenara', $maintenanceService);
        $this->businessWithService('Outra Área', $electricityService);

        $this->get(route('marketplace.index', [
            'servico' => 'Montagem',
            'cidade' => 'MG|Almenara',
            'categoria' => 'manutencao',
        ]))
            ->assertOk()
            ->assertSee('Montagem em Almenara')
            ->assertDontSee('Outra Área')
            ->assertSee('name="categoria" value="manutencao"', false);
    }

    public function test_card_shows_professional_details_and_provider_invite_without_fake_results(): void
    {
        [, $service] = $this->categoryWithService('Manutenção', 'manutencao');
        $this->businessWithService('Montagem Residencial', $service);

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('empresa encontrada')
            ->assertSee('Montagem Residencial')
            ->assertSee('Ver perfil e serviços')
            ->assertSee('Seu trabalho também pode aparecer aqui.')
            ->assertDontSee('5 estrelas')
            ->assertDontSee('Avaliação verificada');
    }

    public function test_unknown_category_has_no_results_and_can_be_cleared(): void
    {
        [, $service] = $this->categoryWithService('Manutenção', 'manutencao');
        $this->businessWithService('Montagem Residencial', $service);

        $this->get(route('marketplace.index', ['categoria' => 'desconhecida']))
            ->assertOk()
            ->assertSee('Nenhum profissional encontrado nesta busca')
            ->assertSee('Ver todos os profissionais')
            ->assertDontSee('Montagem Residencial');
    }
}
