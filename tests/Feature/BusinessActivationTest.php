<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Client;
use App\Models\Quote;
use App\Models\User;
use App\Services\BusinessActivationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_activation_counts_distinct_businesses_from_selected_signup_cohort(): void
    {
        // An older business is excluded even if it became active today.
        $old = Business::factory()->create([
            'created_at' => now()->subDays(45),
            'onboarding_completed_at' => now(),
        ]);

        $incomplete = Business::factory()->create([
            'name' => 'Empresa Sem Configuração',
            'onboarding_completed_at' => null,
            'public_profile_enabled' => false,
        ]);

        $listed = Business::factory()->create([
            'name' => 'Empresa Publicada',
            'onboarding_completed_at' => now(),
            'public_profile_enabled' => true,
            'public_slug' => 'empresa-publicada',
            'public_services' => 'Instalação e manutenção',
            'city' => 'Almenara',
        ]);

        $withClient = Business::factory()->create([
            'name' => 'Empresa Com Cliente',
            'onboarding_completed_at' => now(),
        ]);
        Client::factory()->create(['business_id' => $withClient->id]);

        $withQuote = Business::factory()->create([
            'name' => 'Empresa Com Proposta',
            'onboarding_completed_at' => now(),
            'public_profile_enabled' => false,
        ]);
        $client = Client::factory()->create(['business_id' => $withQuote->id]);

        Quote::factory()->create([
            'business_id' => $withQuote->id,
            'client_id' => $client->id,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $oldClient = Client::factory()->create(['business_id' => $old->id]);
        Quote::factory()->create([
            'business_id' => $old->id,
            'client_id' => $oldClient->id,
        ]);

        $summary = app(BusinessActivationService::class)->summary(
            now()->subDays(7),
            now()
        );

        $this->assertSame(4, $summary['registered']);
        $this->assertSame(3, $summary['configured']);
        $this->assertSame(1, $summary['public_profiles']);
        $this->assertSame(2, $summary['with_clients']);
        $this->assertSame(1, $summary['with_quotes']);
        $this->assertSame(1, $summary['with_sent_quotes']);
        $this->assertSame(2, $summary['activated']);
        $this->assertSame(2, $summary['not_activated']);
        $this->assertSame(50.0, $summary['activation_rate']);
    }

    public function test_publication_and_quote_of_same_business_are_one_activation(): void
    {
        $business = Business::factory()->create([
            'public_profile_enabled' => true,
            'public_slug' => 'empresa-unica',
            'public_services' => 'Reparos',
            'city' => 'Almenara',
        ]);
        $client = Client::factory()->create(['business_id' => $business->id]);
        Quote::factory()->create([
            'business_id' => $business->id,
            'client_id' => $client->id,
        ]);

        $summary = app(BusinessActivationService::class)->summary(
            now()->subDays(7),
            now()
        );

        $this->assertSame(1, $summary['registered']);
        $this->assertSame(1, $summary['public_profiles']);
        $this->assertSame(1, $summary['with_quotes']);
        $this->assertSame(1, $summary['activated']);
        $this->assertSame(100.0, $summary['activation_rate']);
    }

    public function test_activation_report_uses_no_new_tracking_tables(): void
    {
        $summary = app(BusinessActivationService::class)->summary(
            now()->subDays(7),
            now()
        );

        $this->assertSame(0, $summary['registered']);
        $this->assertSame(0.0, $summary['activation_rate']);
    }

    public function test_admin_can_filter_companies_without_proposals(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        Business::factory()->create(['name' => 'Empresa Sem Proposta']);
        $withQuote = Business::factory()->create(['name' => 'Empresa Com Proposta']);
        $client = Client::factory()->create(['business_id' => $withQuote->id]);

        Quote::factory()->create([
            'business_id' => $withQuote->id,
            'client_id' => $client->id,
        ]);

        Livewire::actingAs($admin)
            ->test('pages::admin.businesses.index')
            ->set('activationFilter', 'without_quote')
            ->assertSee('Empresa Sem Proposta')
            ->assertDontSee('Empresa Com Proposta');
    }

    public function test_admin_can_filter_companies_still_without_activation(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        Business::factory()->create([
            'name' => 'Empresa Ainda Inativa',
            'public_profile_enabled' => false,
        ]);
        Business::factory()->create([
            'name' => 'Empresa Já Publicada',
            'public_profile_enabled' => true,
            'public_slug' => 'empresa-ja-publicada',
            'public_services' => 'Eletricista',
            'city' => 'Almenara',
        ]);

        Livewire::actingAs($admin)
            ->test('pages::admin.businesses.index')
            ->set('activationFilter', 'not_activated')
            ->assertSee('Empresa Ainda Inativa')
            ->assertDontSee('Empresa Já Publicada');
    }

    public function test_dashboard_offers_profile_publication_to_new_company(): void
    {
        $user = User::factory()->create();
        $user->business()->create([
            'name' => 'Negócio Novo',
            'onboarding_completed_at' => now(),
            'public_profile_enabled' => false,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Configurar perfil público')
            ->assertSee(route('settings.business'));
    }
}
