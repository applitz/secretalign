<?php

namespace App\Support;

/**
 * Turns a doctor's saved billing fields into the lines printed on an invoice.
 *
 * Many older profiles have the postal code, city, country or VAT number typed
 * into the billing address, some also in their own fields. A part is only
 * added when the address does not already contain it.
 */
class InvoiceRecipient
{
    /** @return string[] address lines, unescaped */
    public static function addressLines($user): array
    {
        $address = trim((string) $user->billing_address);
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $address))));

        $place = [];
        foreach ([$user->postal_code, $user->city] as $part) {
            $part = trim((string) $part);
            if ($part !== '' && !self::contains($address, $part)) {
                $place[] = $part;
            }
        }
        if ($place) {
            $lines[] = implode(' ', $place);
        }

        $country = trim((string) $user->country);
        if ($country !== '' && !self::contains(implode(' ', $lines), $country)) {
            $lines[] = $country;
        }

        return $lines;
    }

    /** VAT number without a typed label ("VAT ID: RO123" => "RO123"), or null if it is missing or already in the address. */
    public static function vat($user): ?string
    {
        $vat = trim(preg_replace('/^\s*(vat|tax|uid)\b[\s.\-]*(id|no|nr|number)?\b[\s.:#\-]*/iu', '', (string) $user->vat));
        if ($vat === '') {
            return null;
        }

        $plain = fn ($value) => mb_strtolower(preg_replace('/[^\pL\pN]/u', '', (string) $value));

        return $plain($vat) !== '' && str_contains($plain($user->billing_address), $plain($vat)) ? null : $vat;
    }

    /** Whole-word, case-insensitive search. */
    private static function contains(string $text, string $part): bool
    {
        return (bool) preg_match('/(?<![\pL\pN])' . preg_quote($part, '/') . '(?![\pL\pN])/iu', $text);
    }
}
