<?php

namespace App\Support;

class DocumentValidator
{
    public static function normalize(?string $document): ?string
    {
        if ($document === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $document);

        return $digits === '' ? null : $digits;
    }

    public static function type(?string $document): ?string
    {
        $digits = self::normalize($document);

        return match (strlen((string) $digits)) {
            11 => 'cpf',
            14 => 'cnpj',
            default => null,
        };
    }

    public static function isValid(?string $document): bool
    {
        $digits = self::normalize($document);

        return match (self::type($digits)) {
            'cpf' => self::isValidCpf($digits),
            'cnpj' => self::isValidCnpj($digits),
            default => false,
        };
    }

    private static function isValidCpf(string $cpf): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($position = 9; $position < 11; $position++) {
            $sum = 0;

            for ($index = 0; $index < $position; $index++) {
                $sum += (int) $cpf[$index] * (($position + 1) - $index);
            }

            $digit = (($sum * 10) % 11) % 10;

            if ((int) $cpf[$position] !== $digit) {
                return false;
            }
        }

        return true;
    }

    private static function isValidCnpj(string $cnpj): bool
    {
        if (preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        $weights = [
            [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        ];

        for ($position = 12; $position < 14; $position++) {
            $sum = 0;

            for ($index = 0; $index < $position; $index++) {
                $sum += (int) $cnpj[$index] * $weights[$position - 12][$index];
            }

            $remainder = $sum % 11;
            $digit = $remainder < 2 ? 0 : 11 - $remainder;

            if ((int) $cnpj[$position] !== $digit) {
                return false;
            }
        }

        return true;
    }
}
