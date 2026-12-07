<?php

namespace App\Support;

/**
 * Temas puramente decorativos. Nenhum tema implica formação, certificação
 * ou verificação do profissional. As cores são valores fixos do aplicativo.
 */
class MarketplaceCategoryTheme
{
    /** @return array{from: string, to: string, accent: string, icon: string} */
    public static function for(?string $slug): array
    {
        return match ($slug) {
            'tecnologia' => [
                'from' => '#0C354B', 'to' => '#12627D', 'accent' => '#93DFEF', 'icon' => 'technology',
            ],
            'telecomunicacoes' => [
                'from' => '#283267', 'to' => '#4755A8', 'accent' => '#B8C6FF', 'icon' => 'antenna',
            ],
            'construcao', 'marcenaria', 'serralheria' => [
                'from' => '#583923', 'to' => '#A36A38', 'accent' => '#F7D2A4', 'icon' => 'construction',
            ],
            'eletrica', 'seguranca-eletronica' => [
                'from' => '#103F43', 'to' => '#128B82', 'accent' => '#A2F3DE', 'icon' => 'security',
            ],
            'jardinagem', 'servicos-rurais' => [
                'from' => '#194832', 'to' => '#398C59', 'accent' => '#B6EDB5', 'icon' => 'nature',
            ],
            'fotografia', 'design', 'eventos' => [
                'from' => '#432957', 'to' => '#8D5BA1', 'accent' => '#F2C8FE', 'icon' => 'camera',
            ],
            'limpeza', 'refrigeracao-climatizacao' => [
                'from' => '#13516D', 'to' => '#2BA8B9', 'accent' => '#C0F8FF', 'icon' => 'sparkle',
            ],
            'beleza', 'cuidados-pets' => [
                'from' => '#653149', 'to' => '#AD6486', 'accent' => '#FFD6E5', 'icon' => 'heart',
            ],
            'automotivo', 'fretes-mudancas', 'fretes-e-mudancas', 'transporte' => [
                'from' => '#643C20', 'to' => '#B47C36', 'accent' => '#FFE1A9', 'icon' => 'vehicle',
            ],
            'aulas-particulares', 'educacao-aulas' => [
                'from' => '#224F6B', 'to' => '#4F86AA', 'accent' => '#D3EEFF', 'icon' => 'book',
            ],
            'contabilidade', 'servicos-administrativos' => [
                'from' => '#274A53', 'to' => '#4B818B', 'accent' => '#C8EDF2', 'icon' => 'documents',
            ],
            default => [
                'from' => '#075C4B', 'to' => '#10957C', 'accent' => '#B5F7DB', 'icon' => 'tools',
            ],
        };
    }
}
