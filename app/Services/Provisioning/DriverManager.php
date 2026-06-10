<?php

namespace App\Services\Provisioning;

use App\Services\Provisioning\Pterodactyl\PterodactylDriver;
use InvalidArgumentException;

class DriverManager
{
    /** @var array<string, class-string<ServiceDriver>> */
    protected static array $drivers = [
        'pterodactyl' => PterodactylDriver::class,
    ];

    public static function driver(string $name): ServiceDriver
    {
        $class = static::$drivers[$name] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException("Unknown service driver [{$name}].");
        }

        return app($class);
    }

    /** @return array<string, string> name => label */
    public static function available(): array
    {
        return collect(static::$drivers)
            ->map(fn (string $class) => app($class)->name())
            ->all();
    }

    public static function register(string $name, string $class): void
    {
        static::$drivers[$name] = $class;
    }
}
