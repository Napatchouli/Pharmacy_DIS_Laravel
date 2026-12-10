<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

final class DateTimeDisplay
{
    public const TIMEZONE = 'Asia/Bangkok';

    public static function format(?DateTimeInterface $value): string
    {
        return $value === null
            ? ''
            : Carbon::instance($value)
                ->setTimezone(self::TIMEZONE)
                ->format('d/m/Y H:i');
    }
}
