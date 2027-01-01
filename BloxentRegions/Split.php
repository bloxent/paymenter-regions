<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Models\InvoiceSnapshot;
use App\Models\TaxRate;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Paymenter\Extensions\Others\BloxentRegions\Models\Area;

/**
 * One tax out of several, like GST and QST.
 *
 * Paymenter keeps one name and one rate with two digits after the point. The name of a tax with parts says each part with
 * its exact rate, so a bill stays right to the cent for ever, and every theme shows the parts without knowing about them.
 */
class Split
{
    private const string PART = '(.+?) (\d+(?:\.\d+)?)%';

    /** @param  list<array{name: string, rate: float|string}>  $parts */
    public static function rate(array $parts): float
    {
        return round(array_sum(array_map(fn (array $one): float => (float) $one['rate'], $parts)), 4);
    }

    /** @param  list<array{name: string, rate: float|string}>  $parts */
    public static function name(array $parts, bool $exact = false): string
    {
        if (count($parts) === 1 && (! $exact || round((float) $parts[0]['rate'], 2) === (float) $parts[0]['rate'])) {
            return $parts[0]['name'];
        }

        return implode(' + ', array_map(fn (array $one): string => $one['name'].' '.(float) $one['rate'].'%', $parts));
    }

    /** @return list<array{name: string, rate: float}> what the name of a tax says, when it fits the rate beside it */
    public static function read(?string $name, float $rate): array
    {
        $parts = [];
        foreach (explode(' + ', (string) $name) as $one) {
            if (! preg_match('/^'.self::PART.'$/u', $one, $is)) {
                return [];
            }
            $parts[] = ['name' => $is[1], 'rate' => (float) $is[2]];
        }

        return abs(self::rate($parts) - $rate) <= 0.0051 ? $parts : [];
    }

    /** Paymenter found the rate of the country. This is the one of the state, when there is one. */
    public static function found(TaxRate $tax): void
    {
        $who = Regions::asks();
        if ($who === null) {
            return;
        }
        $user = $who[0];
        $area = Regions::area($user);
        $one = $area && $area->country === $tax->country ? $area : Area::where(['country' => $tax->country, 'code' => ''])->first();
        if (! $one) {
            return;
        }
        $parts = $one->parts ?? [];
        $tax->setRawAttributes(['name' => $parts ? self::name($parts) : $tax->name, 'rate' => $parts ? self::rate($parts) : 0, 'country' => $tax->country.($one->code === '' ? '' : "-$one->code")] + $tax->getAttributes(), true);
    }

    /** What stands on a bill from now on, whatever is changed later. */
    public static function keep(InvoiceSnapshot $kept): void
    {
        $user = $kept->invoice?->user;
        if (! $kept->tax_name) {
            // Without a name Paymenter would look the tax up again each time, with the rates of that day.
            $country = $user ? Regions::said($user) : null;
            $area = $user ? Regions::area($user) : null;
            $kept->forceFill(['tax_name' => Regions::reverse($user) ? 'Reverse charge' : 'No tax', 'tax_rate' => 0, 'tax_country' => $country ? $country.($area && $area->code !== '' ? "-$area->code" : '') : null]);

            return;
        }
        $exact = (float) $kept->getAttributes()['tax_rate'];
        if (round($exact, 2) !== $exact && ! self::read($kept->tax_name, $exact)) {
            $kept->tax_name = self::name([['name' => $kept->tax_name, 'rate' => $exact]], true);
        }
        self::exact($kept, $exact);
    }

    public static function load(InvoiceSnapshot $kept): void
    {
        $rate = (float) ($kept->getAttributes()['tax_rate'] ?? 0);
        if ($rate > 0 && ($parts = self::read($kept->tax_name, $rate))) {
            self::exact($kept, self::rate($parts));
            if (count($parts) === 1 && round($parts[0]['rate'], 2) !== $parts[0]['rate']) {
                $kept->setRawAttributes(['tax_name' => $parts[0]['name']] + $kept->getAttributes(), true);
            }
        }
    }

    private static function exact(InvoiceSnapshot $kept, float $rate): void
    {
        $kept->mergeCasts(['tax_rate' => 'float']);
        $kept->setRawAttributes(['tax_rate' => $rate] + $kept->getAttributes(), $kept->exists);
    }
}
