<?php

namespace App\Modules\OrdemServico\Enums;

enum TicketOrigin: string
{
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';
    case Email = 'email';
    case InPerson = 'in_person';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Phone => 'Telefone',
            self::WhatsApp => 'WhatsApp',
            self::Email => 'E-mail',
            self::InPerson => 'Presencial',
            self::Other => 'Outro',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
