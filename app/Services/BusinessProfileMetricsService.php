<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessProfileDailyMetric;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BusinessProfileMetricsService
{
    public function recordView(Business $business, Request $request): void
    {
        if ($this->isOwner($business, $request) || $this->isAutomatedRequest($request)) {
            return;
        }

        // A mesma sessão conta no máximo uma visita por perfil a cada 30 minutos.
        // Não gravamos IP, e-mail, user-agent ou identificador do visitante na tabela.
        $sessionId = $request->session()->getId();
        $cacheKey = 'public_profile_view_'.hash(
            'sha256',
            $business->id.'|'.$sessionId
        );

        if (! Cache::add($cacheKey, true, now()->addMinutes(30))) {
            return;
        }

        $this->increment($business, 'profile_views');
    }

    public function recordWhatsAppClick(Business $business, Request $request): void
    {
        if ($this->isOwner($business, $request) || $this->isAutomatedRequest($request)) {
            return;
        }

        $this->increment($business, 'whatsapp_clicks');
    }

    /** @return array{views: int, whatsapp_clicks: int} */
    public function lastThirtyDays(Business $business): array
    {
        $query = BusinessProfileDailyMetric::query()
            ->where('business_id', $business->id)
            ->whereBetween('date', [
                today()->subDays(29)->toDateString(),
                today()->toDateString(),
            ]);

        return [
            'views' => (int) (clone $query)->sum('profile_views'),
            'whatsapp_clicks' => (int) (clone $query)->sum('whatsapp_clicks'),
        ];
    }

    private function increment(Business $business, string $column): void
    {
        $daily = BusinessProfileDailyMetric::query()->firstOrCreate([
            'business_id' => $business->id,
            'date' => today()->toDateString(),
        ]);

        $daily->increment($column);
    }

    private function isOwner(Business $business, Request $request): bool
    {
        return $request->user()?->business?->id === $business->id;
    }

    private function isAutomatedRequest(Request $request): bool
    {
        $userAgent = (string) $request->userAgent();

        return preg_match(
            '/bot|crawler|spider|slurp|preview|headless|facebookexternalhit|whatsapp/i',
            $userAgent
        ) === 1;
    }
}
