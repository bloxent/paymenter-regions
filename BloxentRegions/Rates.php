<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/** What one money is worth in another: the reference rates of the European Central Bank, once a working day. */
class Rates
{
    public const string AT = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';

    private const string TABLE = 'ext_bloxent_regions_rates';

    /** Older ones are not used any more. Around feasts there may be none for some days. */
    private const int DAYS = 10;

    /** A few times a day is enough, and only when something here needs them. */
    public static function keep(): void
    {
        if (Cache::add('bxregions.rates', true, now()->addHours(4)) && ! self::fetch()) {
            Cache::put('bxregions.rates', true, now()->addHour());
        }
    }

    /** An answer that makes no sense changes nothing. */
    public static function fetch(): bool
    {
        try {
            $said = Http::timeout(15)->get(self::AT);
            $text = $said->successful() ? $said->body() : '';
        } catch (Throwable) {
            $text = '';
        }
        if (! preg_match('/<Cube time=[\'"](\d{4}-\d\d-\d\d)[\'"]/', $text, $day) || ! preg_match_all('/<Cube currency=[\'"]([A-Z]{3})[\'"] rate=[\'"](\d+(?:\.\d+)?)[\'"]/', $text, $all, PREG_SET_ORDER) || count($all) < 10) {
            return false;
        }
        $rows = [['code' => 'EUR', 'rate' => 1, 'day' => $day[1]]];
        foreach ($all as [, $code, $rate]) {
            if ((float) $rate > 0) {
                $rows[] = ['code' => $code, 'rate' => $rate, 'day' => $day[1]];
            }
        }
        DB::table(self::TABLE)->upsert($rows, ['code'], ['rate', 'day']);

        return true;
    }

    public static function day(): ?Carbon
    {
        $day = DB::table(self::TABLE)->max('day');

        return $day ? Carbon::parse($day) : null;
    }

    /** One of the first is so many of the second. Null when nobody can say. */
    public static function of(string $from, string $to): ?float
    {
        if ($from === $to) {
            return 1.0;
        }
        $all = DB::table(self::TABLE)->whereIn('code', [$from, $to])->where('day', '>=', today()->subDays(self::DAYS)->toDateString())->pluck('rate', 'code');

        return isset($all[$from], $all[$to]) ? (float) $all[$to] / (float) $all[$from] : null;
    }

    /** @return list<string> */
    public static function known(): array
    {
        return DB::table(self::TABLE)->orderBy('code')->pluck('code')->all();
    }
}
