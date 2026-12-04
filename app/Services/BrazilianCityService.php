<?php

namespace App\Services;

use App\Models\Business;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class BrazilianCityService
{
    /** @return array<string, string> */
    public function states(): array
    {
        return [
            'AC' => 'Acre',
            'AL' => 'Alagoas',
            'AP' => 'Amapá',
            'AM' => 'Amazonas',
            'BA' => 'Bahia',
            'CE' => 'Ceará',
            'DF' => 'Distrito Federal',
            'ES' => 'Espírito Santo',
            'GO' => 'Goiás',
            'MA' => 'Maranhão',
            'MT' => 'Mato Grosso',
            'MS' => 'Mato Grosso do Sul',
            'MG' => 'Minas Gerais',
            'PA' => 'Pará',
            'PB' => 'Paraíba',
            'PR' => 'Paraná',
            'PE' => 'Pernambuco',
            'PI' => 'Piauí',
            'RJ' => 'Rio de Janeiro',
            'RN' => 'Rio Grande do Norte',
            'RS' => 'Rio Grande do Sul',
            'RO' => 'Rondônia',
            'RR' => 'Roraima',
            'SC' => 'Santa Catarina',
            'SP' => 'São Paulo',
            'SE' => 'Sergipe',
            'TO' => 'Tocantins',
        ];
    }

    /**
     * Only places with published professionals appear in public searches.
     *
     * @return list<array{value: string, label: string}>
     */
    public function listedCities(): array
    {
        return Business::query()
            ->publiclyListed()
            ->where('city', '<>', '')
            ->select(['city', 'state'])
            ->distinct()
            ->orderBy('city')
            ->orderBy('state')
            ->get()
            ->map(function (Business $business): array {
                $uf = strtoupper(trim((string) $business->state));
                $city = trim((string) $business->city);

                return [
                    'value' => $uf !== '' ? $uf.'|'.$city : $city,
                    'label' => $uf !== '' ? $city.' — '.$uf : $city,
                ];
            })
            ->all();
    }

    /** @return list<string> */
    public function cities(?string $state): array
    {
        $state = strtoupper(trim((string) $state));

        if (! array_key_exists($state, $this->states())) {
            return [];
        }

        $key = 'ibge_municipios_uf_'.$state.'_v1';

        $cached = Cache::get($key);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        // Lista oficial sob demanda, armazenada em cache por 30 dias.
        // Falha de rede não é armazenada em cache, para permitir nova tentativa.
        try {
            $response = Http::acceptJson()
                ->timeout(6)
                ->get('https://servicodados.ibge.gov.br/api/v1/localidades/estados/'.$state.'/municipios');

            if (! $response->successful() || ! is_array($response->json())) {
                return [];
            }

            $cities = collect($response->json())
                ->filter(fn ($city) => is_array($city) && is_string($city['nome'] ?? null))
                ->map(fn (array $city) => trim($city['nome']))
                ->filter()
                ->unique()
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();

            if ($cities !== []) {
                Cache::put($key, $cities, now()->addDays(30));
            }

            return $cities;
        } catch (Throwable) {
            return [];
        }
    }
}
