<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class EatDisplay
{
    public const ZONE = 'Africa/Dar_es_Salaam';
    public const DATE = 'd/m/Y';
    public const STAMP = 'd/m/Y H:i \E\A\T';

    // Only convert instants. Publication and target dates are calendar dates.
    public static function stamp(?DateTimeInterface $value): ?string
    {
        return self::local($value)?->format(self::STAMP);
    }

    public static function local(?DateTimeInterface $value): ?DateTimeImmutable
    {
        return $value === null ? null : DateTimeImmutable::createFromInterface($value)
            ->setTimezone(new DateTimeZone(self::ZONE));
    }
}
