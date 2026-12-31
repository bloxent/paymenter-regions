<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Models\TaxRate;

/** The countries of the EU with their normal rate of value added tax. */
class Eu
{
    /** As europa.eu gave them on 13 July 2026. Shown to the owner before anything is written. */
    public const string DAY = '13 July 2026';

    public const array RATES = ['AT' => 20, 'BE' => 21, 'BG' => 20, 'HR' => 25, 'CY' => 19, 'CZ' => 21, 'DK' => 25, 'EE' => 24, 'FI' => 25.5, 'FR' => 20, 'DE' => 19, 'GR' => 24, 'HU' => 27, 'IE' => 23, 'IT' => 22, 'LV' => 21, 'LT' => 21, 'LU' => 17, 'MT' => 18, 'NL' => 21, 'PL' => 23, 'PT' => 23, 'RO' => 21, 'SK' => 23, 'SI' => 22, 'ES' => 21, 'SE' => 25];

    /** @return array<string, string> */
    public static function names(): array
    {
        return collect(array_keys(self::RATES))->mapWithKeys(fn (string $one): array => [$one => config("app.countries.$one", $one)])->sort()->all();
    }

    /**
     * Writes them where Paymenter looks for them.
     *
     * @param  string|null  $home  the rate of this country for all of them, or each its own
     * @return array{int, int} new, and changed
     */
    public static function write(?string $home, bool $change): array
    {
        $new = $changed = 0;
        foreach (self::RATES as $country => $rate) {
            $rate = $home ? self::RATES[$home] : $rate;
            $one = TaxRate::withoutGlobalScopes()->where('country', $country)->first();
            if (! $one) {
                TaxRate::create(['name' => 'VAT', 'rate' => $rate, 'country' => $country]);
                $new++;
            } elseif ($change && (float) $one->rate !== (float) $rate) {
                $one->update(['rate' => $rate]);
                $changed++;
            }
        }

        return [$new, $changed];
    }
}
