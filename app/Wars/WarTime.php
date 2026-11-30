<?php

namespace App\Wars;

use App\Models\War;
use Illuminate\Support\Carbon;

// How a war's date and time are written
class WarTime
{
    public static function time(Carbon $time): string
    {
        return $time->format('h:i').' '.self::half($time);
    }

    // minutes only when not on the hour
    public static function shortTime(Carbon $time): string
    {
        return $time->format($time->minute ? 'g:i' : 'g').' '.self::half($time);
    }

    // الأحد، 22 نوفمبر · 8 م / Sun, 22 Nov · 8 PM
    public static function shortLabel(War $war): string
    {
        return $war->game_time->locale(app()->getLocale())->translatedFormat(__('war.short_date_format')).' · '.self::shortTime($war->game_time);
    }

    private static function half(Carbon $time): string
    {
        return __($time->hour < 12 ? 'war.am' : 'war.pm');
    }
}
