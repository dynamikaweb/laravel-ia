<?php

return [
    'ligada' => (bool) env('IA_LIGADA', false),
    'fornecedor' => env('IA_FORNECEDOR', 'anthropic'),
    'chave' => env('IA_CHAVE'),
    'modelos' => [
        'economico' => env('IA_MODELO_ECONOMICO'),
        'avancado' => env('IA_MODELO_AVANCADO'),
    ],
    'opcoes_do_fornecedor' => [],
    'precos' => [],
    'teto_mensal' => 0,
    'teto_padrao_da_instituicao' => 0,
    'tempo_na_tela' => 10,
    'tempo_na_fila' => 120,
    'meses_do_registro' => 24,
    'avaliacoes' => [],
    'chaves_para_avaliar' => [
        'anthropic' => env('IA_CHAVE_ANTHROPIC'),
        'openai' => env('IA_CHAVE_OPENAI'),
        'gemini' => env('IA_CHAVE_GEMINI'),
    ],
];
