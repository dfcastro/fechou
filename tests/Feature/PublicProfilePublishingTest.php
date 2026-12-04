<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PublicProfilePublishingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('ibge_municipios_uf_MG_v1');
        Cache::forget('ibge_municipios_uf_BA_v1');

        Http::fake([
            'servicodados.ibge.gov.br/*' => Http::response([
                ['nome' => 'Almenara'],
                ['nome' => 'Belo Horizonte'],
            ]),
        ]);
    }

    private function category(string $slug): ServiceCategory
    {
        return ServiceCategory::create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'active' => true,
            'sort_order' => 1,
        ]);
    }

    private function service(ServiceCategory $category, string $slug): Service
    {
        return Service::create([
            'service_category_id' => $category->id,
            'name' => ucfirst($slug),
            'slug' => $slug,
            'active' => true,
            'sort_order' => 1,
        ]);
    }

    private function professional(bool $completed = true): User
    {
        $user = User::factory()->create();

        $user->business()->create([
            'name' => 'Profissional de Teste',
            'whatsapp' => '33999999999',
            'state' => 'MG',
            'onboarding_completed_at' => $completed ? now() : null,
        ]);

        return $user->fresh();
    }

    public function test_guests_cannot_publish_a_profile(): void
    {
        $this->get(route('profile.publish'))
            ->assertRedirect(route('login'));
    }

    public function test_unfinished_onboarding_is_not_bypassed(): void
    {
        $user = $this->professional(false);

        $this->actingAs($user)
            ->get(route('profile.publish'))
            ->assertRedirect(route('onboarding'));
    }

    public function test_user_can_publish_profile_with_valid_city_category_and_services(): void
    {
        $category = $this->category('reformas');
        $service = $this->service($category, 'pintura');
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->assertSee('Mostre seu trabalho para novos clientes')
            ->set('city', 'Almenara')
            ->set('categoryId', (string) $category->id)
            ->set('serviceIds', [(string) $service->id])
            ->set('description', 'Atendimento em Almenara e região.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Perfil publicado com sucesso!');

        $business = $user->fresh()->business;

        $this->assertTrue((bool) $business->public_profile_enabled);
        $this->assertSame('Almenara', $business->city);
        $this->assertSame('MG', $business->state);
        $this->assertSame('Pintura', $business->public_services);
        $this->assertSame('Atendimento em Almenara e região.', $business->public_description);
        $this->assertSame('profissional-de-teste-'.$business->id, $business->public_slug);
        $this->assertTrue($business->services()->whereKey($service->id)->exists());

        $this->assertTrue(
            Business::query()->whereKey($business->id)->publiclyListed()->exists()
        );
        $this->get(route('marketplace.show', $business->public_slug))->assertOk();
    }

    public function test_profile_cannot_be_published_without_required_location_and_services(): void
    {
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('city', '')
            ->set('categoryId', '')
            ->set('serviceIds', [])
            ->call('save')
            ->assertHasErrors(['city', 'categoryId', 'serviceIds']);

        $this->assertFalse((bool) $user->fresh()->business->public_profile_enabled);
    }

    public function test_a_service_from_another_category_is_rejected(): void
    {
        $painting = $this->category('pintura');
        $electricity = $this->category('eletrica');
        $this->service($painting, 'pintura-interna');
        $unrelated = $this->service($electricity, 'eletrica-residencial');
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('city', 'Almenara')
            ->set('categoryId', (string) $painting->id)
            ->set('serviceIds', [(string) $unrelated->id])
            ->call('save')
            ->assertHasErrors(['serviceIds.0']);

        $this->assertFalse((bool) $user->fresh()->business->public_profile_enabled);
        $this->assertSame(0, $user->fresh()->business->services()->count());
    }

    public function test_unknown_municipality_is_rejected_and_not_published(): void
    {
        $category = $this->category('reformas');
        $service = $this->service($category, 'pintura');
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('city', 'Cidade inexistente')
            ->set('categoryId', (string) $category->id)
            ->set('serviceIds', [(string) $service->id])
            ->call('save')
            ->assertHasErrors(['city']);

        $this->assertFalse((bool) $user->fresh()->business->public_profile_enabled);
    }

    public function test_selecting_a_new_state_clears_the_previous_city(): void
    {
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('city', 'Almenara')
            ->set('state', 'BA')
            ->assertSet('city', '');
    }

    public function test_existing_public_slug_is_preserved_when_profile_is_updated(): void
    {
        $category = $this->category('manutencao');
        $service = $this->service($category, 'hidraulica');
        $user = $this->professional();
        $business = $user->business;

        $business->update([
            'city' => 'Almenara',
            'public_slug' => 'minha-oficina-original',
            'public_profile_enabled' => true,
            'public_services' => 'Hidraulica',
        ]);
        $business->services()->attach($service->id);

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->assertSet('published', true)
            ->assertSet('categoryId', (string) $category->id)
            ->set('description', 'Pequenos reparos e manutenção.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('published', true);

        $this->assertSame('minha-oficina-original', $business->fresh()->public_slug);
    }

    public function test_changing_category_clears_previously_selected_services(): void
    {
        $first = $this->category('limpeza');
        $service = $this->service($first, 'limpeza-residencial');
        $second = $this->category('reformas');
        $user = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('categoryId', (string) $first->id)
            ->set('serviceIds', [(string) $service->id])
            ->set('categoryId', (string) $second->id)
            ->assertSet('serviceIds', []);
    }
}
