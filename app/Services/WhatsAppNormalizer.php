<?php

namespace App\Services;

/**
 * Normalizes owner WhatsApp numbers to a consistent international digit-only
 * format (E.164 without the leading plus) and builds direct wa.me links.
 */
class WhatsAppNormalizer
{
    /**
     * Normalize a raw user input to international digits, or null when the
     * input cannot be confirmed as a valid phone number.
     *
     * Rules: only spaces, dashes, parentheses and a leading plus are treated
     * as formatting; Indonesian local prefix 0 becomes 62; an existing 62
     * prefix is kept; other digit strings are accepted only as plausible
     * international numbers (8-15 digits, no leading zero).
     */
    public function normalize(string $input): ?string
    {
        $input = trim($input);

        if ($input === '') {
            return null;
        }

        $hasPlus = str_starts_with($input, '+');
        $digits = preg_replace('/[\s\-()]/', '', $input);

        if ($hasPlus) {
            $digits = substr($digits, 1);
        }

        if (preg_match('/^\d+$/', $digits) !== 1) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            if ($hasPlus) {
                return null;
            }

            $digits = '62'.substr($digits, 1);
        }

        $length = strlen($digits);

        if ($length < 8 || $length > 15) {
            return null;
        }

        if (str_starts_with($digits, '62') && $length < 10) {
            return null;
        }

        return $digits;
    }

    /**
     * Direct HTTPS WhatsApp link with a URL-encoded opening message.
     */
    public function link(string $normalizedNumber, string $equipmentName): string
    {
        $message = 'Halo, saya tertarik untuk menyewa '.$equipmentName.'. Apakah peralatan tersebut masih tersedia?';

        return 'https://wa.me/'.$normalizedNumber.'?text='.rawurlencode($message);
    }

    /**
     * Masked representation for audit logs: country prefix and last two
     * digits only, never the full personal contact number.
     */
    public function mask(string $normalizedNumber): string
    {
        if (strlen($normalizedNumber) <= 4) {
            return str_repeat('*', strlen($normalizedNumber));
        }

        return substr($normalizedNumber, 0, 2)
            .str_repeat('*', strlen($normalizedNumber) - 4)
            .substr($normalizedNumber, -2);
    }
}
