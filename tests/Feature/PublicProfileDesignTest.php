<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProfileDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_profile_highlights_services_and_direct_contact(): void
    {
        $business = Business::factory()->create([
            'name' => 'Oficina das Casas',
            'city' => 'Almenara',
            'state' => 'MG',
            'public_profile_enabled' => true,
            'public_slug' => 'oficina-das-casas',
            'whatsapp' => '33988887777',
            'public_services' => 'Montagem de móveis',
            'public_description' => 'Atendimento residencial em Almenara.',
        ]);

        $response = $this->get(route('marketplace.show', $business->public_slug));

        $response->assertOk()
            ->assertSee('Profissional no NegoZia')
            ->assertSee('Oficina das Casas')
            ->assertSee('Almenara')
            ->assertSee('Serviços oferecidos')
            ->assertSee('Montagem de móveis')
            ->assertSee('Sobre o profissional')
            ->assertSee('Atendimento residencial em Almenara.')
            ->assertSee('Conversar pelo WhatsApp')
            ->assertSee('Compartilhar perfil')
            ->assertSee(route('marketplace.contact.whatsapp', $business->public_slug));
    }

    public function test_page_without_optional_description_still_looks_complete(): void
    {
        $business = Business::factory()->create([
            'name' => 'Casa & Serviços',
            'city' => 'Almenara',
            'state' => 'MG',
            'public_profile_enabled' => true,
            'public_slug' => 'casa-servicos',
            'whatsapp' => null,
            'public_services' => 'Montagem de móveis',
            'public_description' => null,
        ]);

        $this->get(route('marketplace.show', $business->public_slug))
            ->assertOk()
            ->assertSee('Conheça os serviços oferecidos')
            ->assertSee('Serviços oferecidos')
            ->assertDontSee('Sobre o profissional')
            ->assertDontSee('Conversar pelo WhatsApp');
    }

    public function test_services_from_relation_and_legacy_text_are_not_duplicated(): void
    {
        $category = ServiceCategory::create([
            'name' => 'Reformas',
            'slug' => 'reformas',
            'sort_order' => 1,
            'active' => true,
        ]);
        $service = Service::create([
            'service_category_id' => $category->id,
            'name' => 'Pintura',
            'slug' => 'pintura',
            'sort_order' => 1,
            'active' => true,
        ]);
        $business = Business::factory()->create([
            'name' => 'Pintura do Vale',
            'city' => 'Almenara',
            'state' => 'MG',
            'public_profile_enabled' => true,
            'public_slug' => 'pintura-do-vale',
            'public_services' => 'Pintura',
        ]);
        $business->services()->attach($service->id);

        $this->get(route('marketplace.show', $business->public_slug))
            ->assertOk()
            ->assertSee('1 serviço divulgado')
            ->assertSee('Pintura');
    }

    public function test_private_profile_remains_inaccessible(): void
    {
        $business = Business::factory()->create([
            'city' => 'Almenara',
            'public_profile_enabled' => false,
            'public_slug' => 'privado-teste',
            'public_services' => 'Elétrica',
        ]);

        $this->get(route('marketplace.show', $business->public_slug))
            ->assertNotFound();
    }
}
