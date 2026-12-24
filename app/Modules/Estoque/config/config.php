<?php

return [
    'name' => 'Estoque',

    /*
    |--------------------------------------------------------------------------
    | Integração com balanças Toledo
    |--------------------------------------------------------------------------
    |
    | O comando `estoque:balanca:exportar` gera o arquivo TXTITENS.TXT no
    | layout de 320 bytes por linha documentado em spec.md (§10).
    |
    */
    'balanca' => [
        'directory' => env('ESTOQUE_BALANCA_DIRECTORY', 'balanca'),
        'filename' => 'TXTITENS.TXT',

        // Unidades tratadas como produto pesável (código com prefixo 2).
        'weighed_units' => ['kg'],

        // Campos sem origem no cadastro de produtos (ver OPEN_QUESTIONS OQ-13).
        'department' => env('ESTOQUE_BALANCA_DEPARTMENT', '00'),
        'label' => env('ESTOQUE_BALANCA_LABEL', '00'),
        'validity_days' => (int) env('ESTOQUE_BALANCA_VALIDITY_DAYS', 0),
    ],
];
