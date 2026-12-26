<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Primeiro administrador (seeder)
    |--------------------------------------------------------------------------
    |
    | Credenciais usadas apenas na criação inicial do primeiro administrador
    | pelo seeder. Defina ACOS_ADMIN_EMAIL e ACOS_ADMIN_PASSWORD no ambiente
    | (ou no .env local, nunca no Git). Em desenvolvimento, se a senha não for
    | definida, o seeder gera uma senha aleatória e exibe uma única vez.
    |
    */

    'name' => env('ACOS_ADMIN_NAME', 'Administrador'),

    'email' => env('ACOS_ADMIN_EMAIL'),

    'password' => env('ACOS_ADMIN_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Empresa inicial (seeder em produção)
    |--------------------------------------------------------------------------
    |
    | Dados mínimos para a criação da primeira empresa no ambiente de produção.
    | O CNPJ deve ter 14 dígitos numéricos.
    |
    */

    'company' => [
        'corporate_name' => env('ACOS_COMPANY_CORPORATE_NAME'),
        'trade_name' => env('ACOS_COMPANY_TRADE_NAME'),
        'cnpj' => env('ACOS_COMPANY_CNPJ'),
    ],

];
