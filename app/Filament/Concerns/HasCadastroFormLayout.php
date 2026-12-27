<?php

namespace App\Filament\Concerns;

use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Alignment;
use Illuminate\Contracts\Support\Htmlable;

trait HasCadastroFormLayout
{
    public function getFormActionsAlignment(): string|Alignment
    {
        return Alignment::End;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this instanceof CreateRecord
            ? 'Preencha os dados e cadastre. Você pode editar depois.'
            : 'Atualize os dados cadastrais e salve as alterações.';
    }
}
