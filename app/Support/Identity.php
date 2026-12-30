<?php

namespace App\Support;

/** Comparable forms of names and numbers: what people type differs in letters, digits and spaces. */
class Identity
{
    public static function digits(?string $value): string
    {
        $value = strtr((string) $value, array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'), str_split('01234567890123456789')));

        return preg_replace('/\D+/', '', $value);
    }

    /**
     * Eleven digits that are not a filler such as 00000000000; otherwise null, so it is never compared.
     * Ten digits are a number that lost its leading zero (most of Relief's came through Excel).
     */
    public static function national(?string $value): ?string
    {
        $digits = self::digits($value);
        $digits = strlen($digits) === 10 ? "0$digits" : $digits;

        return strlen($digits) === 11 && count(array_unique(str_split($digits))) > 2 ? $digits : null;
    }

    /** Digits only, without the leading zeros that some records lost. */
    public static function booklet(?string $value): ?string
    {
        return ltrim(self::digits($value), '0') ?: null;
    }

    public static function name(?string $value): string
    {
        $value = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', mb_strtolower((string) $value));
        $value = strtr($value, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي']);

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value));
    }
}
