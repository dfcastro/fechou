<?php

namespace App\Services;

use App\Models\Business;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Snapshot da ativação das empresas criadas no período selecionado.
 *
 * Diferentemente dos contadores anônimos de acessos, cada empresa é
 * contada uma única vez em cada etapa. As ações podem acontecer depois
 * do período de cadastro: o resultado representa a situação atual
 * dessa mesma coorte, não eventos que ocorreram somente no período.
 *
 * Estes números não indicam atribuição a Google ou Meta Ads.
 */
class BusinessActivationService
{
    public function summary(CarbonInterface $start, CarbonInterface $end): array
    {
        $cohort = Business::query()->whereBetween('created_at', [
            $start->copy()->startOfDay(),
            $end->copy()->endOfDay(),
        ]);

        $registered = (clone $cohort)->count();
        $configured = (clone $cohort)
            ->whereNotNull('onboarding_completed_at')
            ->count();
        $publicProfiles = (clone $cohort)->publiclyListed()->count();
        $withClients = (clone $cohort)->has('clients')->count();
        $withQuotes = (clone $cohort)->has('quotes')->count();
        $withSentQuotes = (clone $cohort)
            ->whereHas('quotes', fn (Builder $query) => $query->whereNotNull('sent_at'))
            ->count();

        // Uma empresa está ativada se publicou seu perfil OU criou uma
        // proposta. Uma empresa que fez os dois conta apenas uma vez.
        $activated = (clone $cohort)
            ->where(function (Builder $query): void {
                $query
                    ->whereHas('quotes')
                    ->orWhere(fn (Builder $query) => $query->publiclyListed());
            })
            ->count();

        return [
            'registered' => $registered,
            'configured' => $configured,
            'public_profiles' => $publicProfiles,
            'with_clients' => $withClients,
            'with_quotes' => $withQuotes,
            'with_sent_quotes' => $withSentQuotes,
            'activated' => $activated,
            'not_activated' => $registered - $activated,
            'activation_rate' => $registered > 0
                ? round(($activated / $registered) * 100, 1)
                : 0.0,
        ];
    }
}
