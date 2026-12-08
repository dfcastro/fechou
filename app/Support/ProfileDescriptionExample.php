<?php

namespace App\Support;

class ProfileDescriptionExample
{
    /**
     * Exemplos opcionais para ajudar o profissional a escrever com suas
     * próprias palavras. Nunca são gravados no perfil automaticamente.
     */
    public static function for(?string $categorySlug): string
    {
        return match ($categorySlug) {
            'tecnologia' => 'Ex.: Faço manutenção de computadores e configuração de redes. Atendo clientes residenciais e pequenos negócios da região.',
            'telecomunicacoes' => 'Ex.: Trabalho com instalação e manutenção de internet rural, antenas e redes. Informe quais serviços você realmente realiza.',
            'seguranca-eletronica' => 'Ex.: Instalo e faço manutenção de câmeras e alarmes. Descreva quais equipamentos atende e em quais cidades.',
            'construcao' => 'Ex.: Trabalho com construção e reforma, incluindo serviços de alvenaria e acabamento. Conte quais etapas você realiza.',
            'eletrica' => 'Ex.: Faço instalações e reparos elétricos residenciais. Informe os tipos de serviço e a região de atendimento.',
            'manutencao', 'assistencia-tecnica' => 'Ex.: Realizo reparos e instalações em domicílio. Conte quais equipamentos ou tipos de manutenção você atende.',
            'marcenaria' => 'Ex.: Trabalho com montagem e reparo de móveis, armários e prateleiras. Explique os serviços que oferece.',
            'limpeza' => 'Ex.: Ofereço limpeza residencial e comercial. Conte quais ambientes atende e como funciona o agendamento.',
            'servicos-rurais' => 'Ex.: Atendo propriedades rurais com manutenção e instalações. Informe os equipamentos e localidades atendidos.',
            'cuidados-pets' => 'Ex.: Ofereço cuidados para cães e gatos. Informe os tipos de atendimento e como funcionam os horários.',
            'educacao-aulas' => 'Ex.: Ofereço aulas particulares e reforço escolar. Conte quais matérias ensina e se atende presencialmente ou online.',
            'jardinagem' => 'Ex.: Faço manutenção e cuidados com jardins e quintais. Descreva os serviços oferecidos.',
            'fotografia', 'eventos' => 'Ex.: Atendo eventos e produções na região. Conte o tipo de trabalho que faz e como funciona o orçamento.',
            default => 'Ex.: Conte quais serviços você realiza, em quais cidades atende e como o cliente pode solicitar um orçamento.',
        };
    }
}
