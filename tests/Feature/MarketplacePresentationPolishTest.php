<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Support\ProfileDescriptionExample;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MarketplacePresentationPolishTest extends TestCase
{
    use RefreshDatabase;

    private function categoryAndService(): array
    {
        $category = ServiceCategory::create([
            'name' => 'Tecnologia',
            'slug' => 'tecnologia',
            'sort_order' => 1,
            'active' => true,
        ]);

        $service = Service::create([
            'service_category_id' => $category->id,
            'name' => 'Manutenção de computadores',
            'slug' => 'manutencao-computadores',
            'sort_order' => 1,
            'active' => true,
        ]);

        return [$category, $service];
    }

    private function publishedBusiness(Service $service, ?string $description = null): Business
    {
        $business = Business::factory()->create([
            'name' => 'Oficina do Vale',
            'city' => 'Almenara',
            'state' => 'MG',
            'public_slug' => 'oficina-do-vale',
            'public_profile_enabled' => true,
            'primary_service_category_id' => $service->service_category_id,
            'public_description' => $description,
            'public_services' => $service->name,
        ]);
        $business->services()->attach($service->id);

        return $business;
    }

    public function test_cards_do_not_repeat_city_in_banner_or_invent_a_professional_description(): void
    {
        [, $service] = $this->categoryAndService();
        $business = $this->publishedBusiness($service);

        $html = $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Oficina do Vale')
            ->assertSee('Almenara / MG')
            ->assertSee('Tecnologia')
            ->assertSee('Manutenção de computadores')
            ->assertDontSee('Serviços em Almenara')
            ->assertDontSee('Conheça os serviços oferecidos e fale diretamente com o profissional.')
            ->getContent();

        // City and category sit together below the professional name,
        // regardless of indentation and whitespace in rendered Blade HTML.
        $this->assertMatchesRegularExpression(
            '/<div class="mt-2 flex flex-wrap items-center justify-between gap-2">.*?Almenara\\s*\\/\\s*MG.*?<span[^>]*>\\s*Tecnologia\\s*<\\/span>/s',
            $html
        );

        $this->assertLessThan(
            strpos($html, 'Almenara / MG'),
            strpos($html, 'Oficina do Vale')
        );

        $this->assertSame('Oficina do Vale', $business->name);
    }

    public function test_genuine_presentation_appears_in_results(): void
    {
        [, $service] = $this->categoryAndService();
        $this->publishedBusiness($service, 'Atendo com manutenção de notebooks em Almenara.');

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Atendo com manutenção de notebooks em Almenara.');
    }

    public function test_publishing_form_displays_relevant_optional_example_without_prefilling_description(): void
    {
        [$category] = $this->categoryAndService();
        $user = User::factory()->create();
        $user->business()->create([
            'name' => 'Profissional de TI',
            'city' => 'Almenara',
            'state' => 'MG',
            'onboarding_completed_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('categoryId', (string) $category->id)
            ->assertSee('Sugestão para sua área:')
            ->assertSee('manutenção de computadores')
            ->assertSet('description', '');

        $this->assertStringContainsString(
            'manutenção de computadores',
            ProfileDescriptionExample::for('tecnologia')
        );
    }

    public function test_business_settings_uses_same_optional_example(): void
    {
        $this->seed(PlanSeeder::class);
        [$category] = $this->categoryAndService();

        $user = User::factory()->create();
        $user->business()->create([
            'name' => 'Profissional de TI',
            'city' => 'Almenara',
            'state' => 'MG',
            'onboarding_completed_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test('pages::settings.business')
            ->set('publicServiceCategoryId', (string) $category->id)
            ->assertSee('Sugestão para sua área:')
            ->assertSee('manutenção de computadores')
            ->assertSet('publicDescription', '');
    }
}
