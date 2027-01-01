<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Models\TaxRate;
use Paymenter\Extensions\Others\BloxentRegions\Models\Area;

/** The normal rate of countries outside the EU, and the provinces of Canada. */
class World
{
    /** Looked up in public lists on this day. Shown to the owner before anything is written. */
    public const string DAY = '1 January 2027';

    /** Countries with more than one normal rate, or one that is only for a time, are left out on purpose. */
    public const array RATES = [
        'AE' => ['VAT', 5], 'AL' => ['VAT', 20], 'AM' => ['VAT', 20], 'AR' => ['IVA', 21], 'AU' => ['GST', 10], 'AZ' => ['VAT', 18], 'BA' => ['VAT', 17], 'BH' => ['VAT', 10], 'CA' => ['GST', 5], 'CH' => ['VAT', 8.1],
        'CL' => ['IVA', 19], 'CO' => ['IVA', 19], 'CR' => ['IVA', 13], 'DO' => ['ITBIS', 18], 'EC' => ['IVA', 15], 'EG' => ['VAT', 14], 'GB' => ['VAT', 20], 'GE' => ['VAT', 18], 'IL' => ['VAT', 18], 'IN' => ['GST', 18], 'IS' => ['VAT', 24],
        'JO' => ['GST', 16], 'JP' => ['Consumption tax', 10], 'KE' => ['VAT', 16], 'KR' => ['VAT', 10], 'KZ' => ['VAT', 16], 'LB' => ['VAT', 11], 'LI' => ['VAT', 8.1], 'MA' => ['VAT', 20], 'MD' => ['VAT', 20], 'ME' => ['VAT', 21], 'MK' => ['VAT', 18],
        'MX' => ['IVA', 16], 'NG' => ['VAT', 7.5], 'NO' => ['VAT', 25], 'NZ' => ['GST', 15], 'OM' => ['VAT', 5], 'PE' => ['IGV', 18], 'PH' => ['VAT', 12], 'RS' => ['VAT', 20], 'SA' => ['VAT', 15], 'SG' => ['GST', 9], 'TH' => ['VAT', 7], 'TN' => ['VAT', 19],
        'TR' => ['VAT', 20], 'TW' => ['VAT', 5], 'UA' => ['VAT', 20], 'UY' => ['IVA', 22], 'UZ' => ['VAT', 12], 'ZA' => ['VAT', 15],
    ];

    /** As canada.ca had them. */
    public const array CANADA = [
        'AB' => ['Alberta', ['GST' => 5]], 'BC' => ['British Columbia', ['GST' => 5, 'PST' => 7]], 'MB' => ['Manitoba', ['GST' => 5, 'RST' => 7]], 'NB' => ['New Brunswick', ['HST' => 15]], 'NL' => ['Newfoundland and Labrador', ['HST' => 15]],
        'NS' => ['Nova Scotia', ['HST' => 14]], 'NT' => ['Northwest Territories', ['GST' => 5]], 'NU' => ['Nunavut', ['GST' => 5]], 'ON' => ['Ontario', ['HST' => 13]], 'PE' => ['Prince Edward Island', ['HST' => 15]],
        'QC' => ['Quebec', ['GST' => 5, 'QST' => 9.975]], 'SK' => ['Saskatchewan', ['GST' => 5, 'PST' => 6]], 'YT' => ['Yukon', ['GST' => 5]],
    ];

    /** @return array<string, string> */
    public static function names(): array
    {
        $all = Regions::names();

        return collect(self::RATES)->mapWithKeys(fn (array $one, string $code): array => [$code => ($all[$code] ?? $code).": $one[0] $one[1] %"])->sort()->all();
    }

    /**
     * @param  list<string>  $countries
     * @return array{int, int} new, and changed
     */
    public static function write(array $countries, bool $change): array
    {
        $new = $changed = 0;
        foreach (array_intersect_key(self::RATES, array_flip($countries)) as $country => [$name, $rate]) {
            $one = TaxRate::withoutGlobalScopes()->where('country', $country)->first();
            if (! $one) {
                TaxRate::create(['name' => $name, 'rate' => $rate, 'country' => $country]);
                $new++;
            } elseif ($change && ((float) $one->rate !== (float) $rate || $one->name !== $name)) {
                $one->update(['name' => $name, 'rate' => $rate]);
                $changed++;
            }
        }

        return [$new, $changed];
    }

    /** @return array{int, int} new, and changed */
    public static function canada(bool $sellersTax, bool $change): array
    {
        $new = $changed = 0;
        foreach (self::CANADA as $code => [$name, $parts]) {
            // The taxes of the provinces themselves are only for those who are registered there.
            $parts = collect($parts)->when(! $sellersTax, fn ($all) => $all->except(['PST', 'RST', 'QST']))->map(fn ($rate, string $tax): array => ['name' => $tax, 'rate' => $rate])->values()->all();
            $one = Area::firstOrNew(['country' => 'CA', 'code' => $code]);
            if (! $one->exists) {
                $new++;
            } elseif ($change) {
                $changed++;
            } else {
                continue;
            }
            $one->fill(['name' => $name, 'parts' => $parts])->save();
        }

        return [$new, $changed];
    }
}
