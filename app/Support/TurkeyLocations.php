<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * 81 il ve ilçeleri (resources/data/il-ilce.json).
 */
final class TurkeyLocations
{
    /** @var array<string, array<int, string>>|null */
    private static ?array $locations = null;

    /**
     * @return array<int, string>
     */
    public static function cities(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return array<int, string>
     */
    public static function districts(string $city): array
    {
        return self::all()[$city] ?? [];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private static function all(): array
    {
        return self::$locations ??= File::json(resource_path('data/il-ilce.json'));
    }
}
