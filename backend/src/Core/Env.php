<?php

declare(strict_types=1);

namespace App\Core;

final class Env
{
    private static ?array $values = null;

    public static function get(string $key, ?string $default = null): ?string
    {
        if (self::$values === null) {
            $file = __DIR__ . '/../../.env';
            self::$values = is_file($file) ? (parse_ini_file($file) ?: []) : [];
        }

        $value = self::$values[$key] ?? getenv($key);
        return ($value === false || $value === null) ? $default : (string) $value;
    }
}
