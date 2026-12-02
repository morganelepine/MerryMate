<?php

namespace App\Support;

/**
 * Christmas cats given at random to SecretMate participants.
 * The folder is the list: adding or deleting a file there is enough.
 */
class SecretMateIcons
{
    private const DIRECTORY = 'images/secret-mate';

    private static ?array $all = null;

    /**
     * @return string[] file names without extension
     */
    public static function all(): array
    {
        return self::$all ??= array_map(
            fn (string $file) => pathinfo($file, PATHINFO_FILENAME),
            glob(public_path(self::DIRECTORY.'/*.svg')),
        );
    }

    /**
     * A random icon, avoiding those already taken while some are left.
     *
     * @param  string[]  $taken
     */
    public static function pick(array $taken = []): string
    {
        $free = array_values(array_diff(self::all(), $taken));
        $pool = $free !== [] ? $free : self::all();

        return $pool[array_rand($pool)];
    }
}
