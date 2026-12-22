<?php

namespace App\Support;

/**
 * Wording, icons and colours for each disaster type and severity.
 * Kept in resources/data/disasters.json so that Blade and JavaScript agree.
 */
class Disasters
{
    private static ?array $catalogue = null;

    /** @return array{label: string, icon: string, advice: string, prompt: string} */
    public static function type(?string $type): array
    {
        $catalogue = self::catalogue();

        return $catalogue['types'][strtolower((string) $type)]
            ?? ['label' => ucfirst((string) $type) ?: $catalogue['other']['label']] + $catalogue['other'];
    }

    public static function types(): array
    {
        return self::catalogue()['types'];
    }

    /** @return array{label: string, meaning: string, color: string} */
    public static function severity(?string $severity): array
    {
        $severities = self::severities();

        return $severities[$severity] ?? $severities['medium'];
    }

    /** Most serious first. */
    public static function severities(): array
    {
        return self::catalogue()['severities'];
    }

    private static function catalogue(): array
    {
        return self::$catalogue ??= json_decode(
            file_get_contents(resource_path('data/disasters.json')), true, flags: JSON_THROW_ON_ERROR
        );
    }
}
