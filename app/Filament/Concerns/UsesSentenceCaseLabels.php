<?php

namespace App\Filament\Concerns;

trait UsesSentenceCaseLabels
{
    public static function hasTitleCaseModelLabel(): bool
    {
        return false;
    }
}
