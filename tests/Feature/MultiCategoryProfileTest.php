<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class MultiCategoryProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('ibge_municipios_uf_MG_v1');
        Http::fake([
            'servicodados.ibge.gov.br/*' => Http::response([['nome' => 'Almenara']]),
        ]);
    }

    private function category(string $slug, string $name): ServiceCategory
    {
        return ServiceCategory::create([
            'name' => $name,
            'slug' => $slug,
            'sort_order' => 1,
            'active' => true,
        ]);
    }

    private function service(ServiceCategory $category, string $slug): Service
    {
        return Service::create([
            'service_category_id' => $category->id,
            'name' => ucfirst($slug),
            'slug' => $slug,
            'sort_order' => 1,
            'active' => true,
        ]);
    }

    private function professional(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $user->business()->create([
            'name' => 'Profissional Multiárea',
            'city' => 'Almenara',
            'state' => 'MG',
            'whatsapp' => '33999999999',
            'onboarding_completed_at' => now(),
        ]);

        return $user->fresh();
    }

    public function test_a_free_professional_can_publish_services_from_multiple_categories(): void
    {
        $tech = $this->category('tecnologia', 'Tecnologia');
        $security = $this->category('seguranca-eletronica', 'Segurança Eletrônica');
        $techService = $this->service($tech, 'redes');
        $securityService = $this->service($security, 'cameras');
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('categoryId', (string) $tech->id)
            ->set('additionalCategoryIds', [(string) $security->id])
            ->set('serviceIds', [(string) $techService->id, (string) $securityService->id])
            ->call('save')
            ->assertHasNoErrors();

        $business = $user->fresh()->business;

        $this->assertTrue((bool) $business->public_profile_enabled);
        $this->assertSame($tech->id, $business->primary_service_category_id);
        $this->assertCount(2, $business->services);
        $this->assertStringContainsString('Redes', $business->public_services);
        $this->assertStringContainsString('Cameras', $business->public_services);

        $this->get(route('marketplace.show', $business->public_slug))
            ->assertOk()->assertSee('Redes')->assertSee('Cameras');

        // O profissional é descoberto pelas duas especialidades.
        $this->get(route('marketplace.index', ['categoria' => 'tecnologia']))
            ->assertOk()->assertSee($business->name);
        $this->get(route('marketplace.index', ['categoria' => 'seguranca-eletronica']))
            ->assertOk()->assertSee($business->name);
    }

    public function test_existing_multi_area_profile_loads_all_services_without_losing_any(): void
    {
        $tech = $this->category('tecnologia', 'Tecnologia');
        $construction = $this->category('construcao', 'Construção');
        $first = $this->service($tech, 'redes');
        $second = $this->service($construction, 'reformas');
        $user = $this->professional();
        $user->business->update([
            'primary_service_category_id' => $construction->id,
            'public_profile_enabled' => true,
            'public_services' => 'Redes, Reformas',
            'public_slug' => 'meu-perfil-original',
        ]);
        $user->business->services()->attach([$first->id, $second->id]);

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->assertSet('categoryId', (string) $construction->id)
            ->assertSet('additionalCategoryIds', [(string) $tech->id])
            ->call('save')
            ->assertHasNoErrors();

        $business = $user->fresh()->business;
        $this->assertCount(2, $business->services);
        $this->assertSame($construction->id, $business->primary_service_category_id);
        $this->assertSame('meu-perfil-original', $business->public_slug);
    }

    public function test_invalid_service_outside_chosen_areas_does_not_alter_publication(): void
    {
        $tech = $this->category('tecnologia', 'Tecnologia');
        $construction = $this->category('construcao', 'Construção');
        $unrelated = $this->service($construction, 'pedreiro');
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('categoryId', (string) $tech->id)
            ->set('serviceIds', [(string) $unrelated->id])
            ->call('save')
            ->assertHasErrors(['serviceIds.0']);

        $this->assertFalse((bool) $user->fresh()->business->public_profile_enabled);
    }

    public function test_removing_a_secondary_category_only_removes_its_service_selections(): void
    {
        $tech = $this->category('tecnologia', 'Tecnologia');
        $security = $this->category('seguranca-eletronica', 'Segurança Eletrônica');
        $first = $this->service($tech, 'redes');
        $second = $this->service($security, 'cameras');
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('categoryId', (string) $tech->id)
            ->set('additionalCategoryIds', [(string) $security->id])
            ->set('serviceIds', [(string) $first->id, (string) $second->id])
            ->set('additionalCategoryIds', [])
            ->assertSet('serviceIds', [(string) $first->id]);
    }

    public function test_settings_allow_secondary_service_categories_without_overwriting_them(): void
    {
        $this->seed(PlanSeeder::class);

        $tech = $this->category('tecnologia', 'Tecnologia');
        $security = $this->category('seguranca-eletronica', 'Segurança Eletrônica');
        $first = $this->service($tech, 'redes');
        $second = $this->service($security, 'cameras');
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::settings.business')
            ->set('publicProfileEnabled', true)
            ->set('publicServiceCategoryId', (string) $tech->id)
            ->set('publicAdditionalCategoryIds', [(string) $security->id])
            ->set('publicServiceIds', [(string) $first->id, (string) $second->id])
            ->call('save')
            ->assertHasNoErrors();

        $business = $user->fresh()->business;
        $this->assertSame($tech->id, $business->primary_service_category_id);
        $this->assertCount(2, $business->services);

        Livewire::actingAs($user)
            ->test('pages::settings.business')
            ->assertSet('publicAdditionalCategoryIds', [(string) $security->id])
            ->assertSet('publicServiceCategoryId', (string) $tech->id);
    }

    public function test_category_themes_use_primary_profession_and_existing_profiles_fallback(): void
    {
        $tech = $this->category('tecnologia', 'Tecnologia');
        $construction = $this->category('construcao', 'Construção');
        $techService = $this->service($tech, 'redes');
        $constructionService = $this->service($construction, 'pintura');

        $first = Business::factory()->create([
            'name' => 'Tec Vale',
            'public_profile_enabled' => true,
            'public_slug' => 'tec-vale',
            'city' => 'Almenara',
            'primary_service_category_id' => $tech->id,
            'public_services' => 'Redes, Pintura',
        ]);
        $first->services()->attach([$constructionService->id, $techService->id]);

        $legacy = Business::factory()->create([
            'name' => 'Pintor Antigo',
            'public_profile_enabled' => true,
            'public_slug' => 'pintor-antigo',
            'city' => 'Almenara',
            'public_services' => 'Pintura',
        ]);
        $legacy->services()->attach($constructionService->id);

        $this->get(route('marketplace.show', $first->public_slug))
            ->assertOk()->assertSee('#0C354B');
        $this->get(route('marketplace.show', $legacy->public_slug))
            ->assertOk()->assertSee('#583923');

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('#0C354B')
            ->assertSee('#583923')
            ->assertSee('category-banner-art', false, false);
    }

    public function test_catalog_expansion_is_additive_and_idempotent(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $this->assertDatabaseHas('service_categories', ['slug' => 'telecomunicacoes']);
        $this->assertDatabaseHas('service_categories', ['slug' => 'servicos-rurais']);
        $this->assertDatabaseHas('service_categories', ['slug' => 'cuidados-pets']);
        $this->assertDatabaseHas('service_categories', ['slug' => 'educacao-aulas']);
        $this->assertDatabaseHas('services', ['slug' => 'instalacao-internet-rural']);
        $this->assertDatabaseHas('services', ['slug' => 'instalacao-gesso-drywall']);

        $categories = ServiceCategory::count();
        $services = Service::count();

        $this->seed(ServiceCatalogSeeder::class);

        $this->assertSame($categories, ServiceCategory::count());
        $this->assertSame($services, Service::count());
        $this->assertGreaterThanOrEqual(23, $categories);
        $this->assertGreaterThanOrEqual(140, $services);
    }
}
