<?php

declare(strict_types=1);

namespace Kkkonrad\Gus\Model\Validator;

class NipValidator
{
    private const WEIGHTS = [6, 5, 7, 2, 3, 4, 5, 6, 7];

    /**
     * Strip everything but digits (spaces, dashes, PL prefix, ...).
     */
    public function normalize(string $nip): string
    {
        return preg_replace('/[^0-9]/', '', $nip) ?? '';
    }

    public function isValid(string $nip): bool
    {
        $nip = $this->normalize($nip);

        if (strlen($nip) !== 10) {
            return false;
        }

        $sum = 0;
        foreach (self::WEIGHTS as $position => $weight) {
            $sum += $weight * (int)$nip[$position];
        }

        $checksum = $sum % 11;

        return $checksum !== 10 && $checksum === (int)$nip[9];
    }
}
