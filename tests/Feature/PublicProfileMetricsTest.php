<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Services\BusinessProfileMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicProfileMetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function publishedBusiness(array $attributes = []): Business
    {
        return Business::factory()->create(array_merge([
            'name' => 'Oficina Local',
            'city' => 'Almenara',
            'state' => 'MG',
            'public_slug' => 'oficina-local',
            'public_profile_enabled' => true,
            'public_services' => 'Montagem de móveis',
            'whatsapp' => '33988887777',
            'onboarding_completed_at' => now(),
        ], $attributes));
    }

    public function test_public_profile_views_are_limited_per_session_for_thirty_minutes(): void
    {
        $business = $this->publishedBusiness();

        // Exercise the same browser session twice. Laravel's array-session
        // test client creates a fresh session ID between separate GET requests.
        $session = app('session')->driver();
        $session->start();

        $request = \Illuminate\Http\Request::create(
            route('marketplace.show', $business->public_slug),
            'GET'
        );
        $request->setLaravelSession($session);

        $metrics = app(BusinessProfileMetricsService::class);
        $metrics->recordView($business, $request);
        $metrics->recordView($business, $request);

        $this->assertDatabaseHas('business_profile_daily_metrics', [
            'business_id' => $business->id,
            'profile_views' => 1,
            'whatsapp_clicks' => 0,
        ]);
    }

    public function test_bots_and_owners_do_not_increase_profile_views(): void
    {
        $business = $this->publishedBusiness();

        $this->withHeader('User-Agent', 'Googlebot/2.1')
            ->get(route('marketplace.show', $business->public_slug))
            ->assertOk();

        $this->withHeader('User-Agent', 'Mozilla/5.0');
        $this->actingAs($business->user)
            ->get(route('marketplace.show', $business->public_slug))
            ->assertOk();

        $this->assertDatabaseCount('business_profile_daily_metrics', 0);
    }

    public function test_contact_button_records_click_and_redirects_to_original_whatsapp(): void
    {
        $business = $this->publishedBusiness();

        $message = 'Olá! Encontrei seu perfil no NegoZia e gostaria de saber mais sobre seus serviços.';
        $expectedUrl = 'https://wa.me/5533988887777?text='.rawurlencode($message);

        $this->get(route('marketplace.show', $business->public_slug))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee(route('marketplace.contact.whatsapp', $business->public_slug));

        $this->post(route('marketplace.contact.whatsapp', $business->public_slug))
            ->assertRedirect($expectedUrl);

        $this->assertDatabaseHas('business_profile_daily_metrics', [
            'business_id' => $business->id,
            'profile_views' => 1,
            'whatsapp_clicks' => 1,
        ]);
    }

    public function test_both_contact_buttons_use_the_same_secure_action(): void
    {
        $business = $this->publishedBusiness();
        $html = $this->get(route('marketplace.show', $business->public_slug))
            ->assertOk()->getContent();

        $url = route('marketplace.contact.whatsapp', $business->public_slug);

        $this->assertSame(2, substr_count($html, 'action="'.$url.'"'));
        $this->assertSame(2, preg_match_all('/<form\\b[^>]*target="_blank"/', $html));
    }

    public function test_unpublished_profiles_and_profiles_without_whatsapp_cannot_be_contacted(): void
    {
        $private = $this->publishedBusiness([
            'public_slug' => 'perfil-privado',
            'public_profile_enabled' => false,
        ]);
        $noWhatsApp = $this->publishedBusiness([
            'public_slug' => 'sem-whatsapp',
            'whatsapp' => null,
        ]);

        $this->post(route('marketplace.contact.whatsapp', $private->public_slug))
            ->assertNotFound();
        $this->post(route('marketplace.contact.whatsapp', $noWhatsApp->public_slug))
            ->assertNotFound();

        $this->assertDatabaseCount('business_profile_daily_metrics', 0);
    }

    public function test_owner_contact_click_does_not_inflate_statistics(): void
    {
        $business = $this->publishedBusiness();

        $this->actingAs($business->user)
            ->post(route('marketplace.contact.whatsapp', $business->public_slug))
            ->assertRedirect();

        $this->assertDatabaseCount('business_profile_daily_metrics', 0);
    }

    public function test_metrics_are_isolated_per_business_and_limited_to_last_thirty_days(): void
    {
        $business = $this->publishedBusiness();
        $other = $this->publishedBusiness([
            'name' => 'Outra Oficina',
            'public_slug' => 'outra-oficina',
        ]);

        $business->profileDailyMetrics()->create([
            'date' => today(),
            'profile_views' => 11,
            'whatsapp_clicks' => 3,
        ]);

        $business->profileDailyMetrics()->create([
            'date' => today()->subDays(31),
            'profile_views' => 99,
            'whatsapp_clicks' => 99,
        ]);

        $other->profileDailyMetrics()->create([
            'date' => today(),
            'profile_views' => 77,
            'whatsapp_clicks' => 55,
        ]);

        $this->assertSame([
            'views' => 11,
            'whatsapp_clicks' => 3,
        ], app(BusinessProfileMetricsService::class)->lastThirtyDays($business));
    }

    public function test_business_dashboard_explains_clicks_are_not_confirmed_conversations(): void
    {
        $business = $this->publishedBusiness();

        $business->profileDailyMetrics()->create([
            'date' => today(),
            'profile_views' => 7,
            'whatsapp_clicks' => 2,
        ]);

        $this->actingAs($business->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Interesse nos seus serviços')
            ->assertSee('Visualizações do perfil')
            ->assertSee('Cliques no WhatsApp')
            ->assertSee('não confirma conversas ou clientes conquistados');
    }
}
