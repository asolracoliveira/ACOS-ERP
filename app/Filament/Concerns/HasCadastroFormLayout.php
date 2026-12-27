<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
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

    public function getBreadcrumb(): string
    {
        if ($this instanceof CreateRecord) {
            return 'Salvar';
        }

        return parent::getBreadcrumb();
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Salvar');
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->label('Salvar e inserir novo');
    }
}
