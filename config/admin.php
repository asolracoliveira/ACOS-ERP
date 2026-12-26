<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Primeiro administrador (seeder)
    |--------------------------------------------------------------------------
    |
    | Credenciais usadas apenas na criação inicial do primeiro administrador
    | pelo seeder. Defina ACOS_ADMIN_EMAIL e ACOS_ADMIN_PASSWORD no ambiente
    | (ou no .env local, nunca no Git). Se a senha não for definida, o seeder
    | gera uma senha aleatória e exibe uma única vez no console.
    |
    */

    'name' => env('ACOS_ADMIN_NAME', 'Administrador'),

    'email' => env('ACOS_ADMIN_EMAIL', 'test@example.com'),

    'password' => env('ACOS_ADMIN_PASSWORD'),

];
