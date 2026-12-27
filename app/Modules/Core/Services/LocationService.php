<?php

namespace App\Modules\Core\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class LocationService
{
    /**
     * @var array<string, string>
     */
    private const STATES = [
        'AC' => 'AC - Acre',
        'AL' => 'AL - Alagoas',
        'AP' => 'AP - Amapá',
        'AM' => 'AM - Amazonas',
        'BA' => 'BA - Bahia',
        'CE' => 'CE - Ceará',
        'DF' => 'DF - Distrito Federal',
        'ES' => 'ES - Espírito Santo',
        'GO' => 'GO - Goiás',
        'MA' => 'MA - Maranhão',
        'MT' => 'MT - Mato Grosso',
        'MS' => 'MS - Mato Grosso do Sul',
        'MG' => 'MG - Minas Gerais',
        'PA' => 'PA - Pará',
        'PB' => 'PB - Paraíba',
        'PR' => 'PR - Paraná',
        'PE' => 'PE - Pernambuco',
        'PI' => 'PI - Piauí',
        'RJ' => 'RJ - Rio de Janeiro',
        'RN' => 'RN - Rio Grande do Norte',
        'RS' => 'RS - Rio Grande do Sul',
        'RO' => 'RO - Rondônia',
        'RR' => 'RR - Roraima',
        'SC' => 'SC - Santa Catarina',
        'SP' => 'SP - São Paulo',
        'SE' => 'SE - Sergipe',
        'TO' => 'TO - Tocantins',
    ];

    /**
     * @return array<string, string>
     */
    public static function states(): array
    {
        return self::STATES;
    }

    /**
     * Consulta o endereço de um CEP no ViaCEP.
     *
     * @return array{street: ?string, district: ?string, city: ?string, state: ?string}|null
     */
    public function lookupCep(string $cep): ?array
    {
        $cep = preg_replace('/\D+/', '', $cep) ?? '';

        if (strlen($cep) !== 8) {
            return null;
        }

        try {
            return Cache::remember(
                'acos:cep:'.$cep,
                now()->addDays(7),
                function () use ($cep): ?array {
                    $response = Http::timeout(4)->acceptJson()->get("https://viacep.com.br/ws/{$cep}/json/");

                    if (! $response->ok()) {
                        return null;
                    }

                    $data = $response->json();

                    if (! is_array($data) || ($data['erro'] ?? false) === true) {
                        return null;
                    }

                    return [
                        'street' => isset($data['logradouro']) ? (string) $data['logradouro'] : null,
                        'district' => isset($data['bairro']) ? (string) $data['bairro'] : null,
                        'city' => isset($data['localidade']) ? (string) $data['localidade'] : null,
                        'state' => isset($data['uf']) ? strtoupper((string) $data['uf']) : null,
                    ];
                },
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<string>
     */
    public function citiesForState(?string $state): array
    {
        $state = strtoupper(trim((string) $state));

        if (! array_key_exists($state, self::STATES)) {
            return [];
        }

        try {
            $cities = Cache::remember(
                'acos:ibge:cities:'.$state,
                now()->addDay(),
                function () use ($state): array {
                    $response = Http::timeout(4)
                        ->acceptJson()
                        ->get("https://servicodados.ibge.gov.br/api/v1/localidades/estados/{$state}/municipios");

                    if (! $response->ok()) {
                        return [];
                    }

                    $data = $response->json();

                    if (! is_array($data)) {
                        return [];
                    }

                    $names = collect($data)
                        ->pluck('nome')
                        ->filter()
                        ->map(fn (mixed $name): string => (string) $name)
                        ->values()
                        ->all();

                    sort($names, SORT_NATURAL | SORT_FLAG_CASE);

                    return $names;
                },
            );
        } catch (Throwable) {
            return [];
        }

        return is_array($cities) ? $cities : [];
    }

    /**
     * @return array<string, string>
     */
    public function searchCities(?string $state, string $search = ''): array
    {
        $cities = $this->citiesForState($state);
        $term = Str::lower(Str::ascii(trim($search)));

        if ($term !== '') {
            $cities = array_values(array_filter(
                $cities,
                fn (string $city): bool => str_contains(Str::lower(Str::ascii($city)), $term),
            ));
        }

        $options = [];

        foreach (array_slice($cities, 0, 80) as $city) {
            $options[$city] = $city;
        }

        return $options;
    }
}
