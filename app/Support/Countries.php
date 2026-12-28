<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/**
 * Single source of truth for the country picker.
 * The list lives in config/countries.php; users.country stores the English name.
 */
class Countries
{
    /** Country names, alphabetical (code => name). */
    public static function all(): array
    {
        $list = config('countries.list', []);
        asort($list, SORT_LOCALE_STRING);

        return $list;
    }

    /** Just the names, for validation. */
    public static function names(): array
    {
        return array_values(config('countries.list', []));
    }

    /** Other names for a country ("uk", "great britain" ...), used by the picker's search. */
    public static function aliasesFor(string $name): array
    {
        return array_map('strval', array_keys(config('countries.aliases', []), $name, true));
    }

    /**
     * Map a free-text value to a canonical country name, or null if unknown.
     * Matches case-insensitively on name, ISO code and known aliases.
     */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $key = mb_strtolower($value);
        $list = config('countries.list', []);

        foreach ($list as $code => $name) {
            if ($key === mb_strtolower($name) || $key === mb_strtolower($code)) {
                return $name;
            }
        }

        $aliases = config('countries.aliases', []);

        return $aliases[$key] ?? null;
    }

    /**
     * Validation rules for the country field.
     * $current: the value already saved on the user being edited. It stays
     * accepted even if it is not in the list, so a user with an old
     * free-text country can still save other profile changes.
     */
    public static function rules(?string $current = null): array
    {
        $allowed = self::names();
        $current = trim((string) $current); // submitted values are trimmed too
        if ($current !== '' && !in_array($current, $allowed, true)) {
            $allowed[] = $current;
        }

        return ['required', 'string', Rule::in($allowed)];
    }
}
