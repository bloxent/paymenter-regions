<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Enums\InvoiceTransactionStatus;
use App\Models\Credit;
use App\Models\InvoiceTransaction;
use Illuminate\Support\Carbon;

/** What came in, by country and rate, for one quarter. */
class Report
{
    /** @return array<string, string> the last nine quarters */
    public static function quarters(): array
    {
        return collect(range(0, 8))->mapWithKeys(function (int $back): array {
            $day = now()->startOfQuarter()->subQuarters($back);

            return ["$day->year-$day->quarter" => "$day->year, quarter $day->quarter"];
        })->all();
    }

    /** @return list<array{country: string, area: string, parts: array<string, float>, rate: float, number: ?string, currency: string, gross: float, tax: float, net: float}> */
    public static function rows(string $quarter): array
    {
        [$year, $n] = array_map(intval(...), explode('-', $quarter)) + [0, 1];
        $from = Carbon::create($year, ($n - 1) * 3 + 1, 1)->startOfDay();

        return self::between($from, $from->copy()->endOfQuarter());
    }

    private static function between(Carbon $from, Carbon $to): array
    {
        $rows = [];
        $all = InvoiceTransaction::where('status', InvoiceTransactionStatus::Succeeded)->whereBetween('created_at', [$from, $to])
            // Money put into an account is taxed when it is spent, not twice.
            ->whereHas('invoice', fn ($invoice) => $invoice->whereDoesntHave('items', fn ($item) => $item->where('reference_type', Credit::class)))
            ->with('invoice.snapshot');
        foreach ($all->lazyById(500) as $one) {
            $kept = $one->invoice->snapshot;
            $rate = (float) ($kept?->tax_rate ?? 0);
            $number = $kept?->properties['vat_number'] ?? null;
            [$country, $area] = explode('-', (string) $kept?->tax_country, 2) + [1 => ''];
            $country = $country !== '' && $country !== 'all' ? $country : (Regions::code($kept?->properties['country'] ?? null) ?? '');
            $gross = (float) $one->amount - (float) $one->refunded_amount;
            $parts = $rate > 0 ? Split::read($kept->tax_name, $rate) : [];
            $key = "$country|$area|$rate|$number|{$one->invoice->currency_code}";
            $rows[$key] ??= ['country' => $country, 'area' => $area, 'parts' => $parts, 'rate' => $rate, 'number' => $number, 'currency' => $one->invoice->currency_code, 'gross' => 0.0, 'tax' => 0.0, 'net' => 0.0];
            $rows[$key]['gross'] += $gross;
        }
        foreach ($rows as &$row) {
            $row['gross'] = round($row['gross'], 2);
            $row['tax'] = round($row['gross'] - $row['gross'] / (1 + $row['rate'] / 100), 2);
            $row['net'] = round($row['gross'] - $row['tax'], 2);
            $row['parts'] = self::shares($row['parts'], $row['tax'], $row['rate']);
        }
        ksort($rows);

        return array_values($rows);
    }

    /**
     * Who gets how much of a tax with parts. The last one takes what is left, so that the sum is right to the cent.
     *
     * @return array<string, float>
     */
    public static function shares(array $parts, float $tax, float $rate): array
    {
        $all = [];
        foreach (count($parts) > 1 && $rate > 0 ? $parts : [] as $at => $one) {
            $all[$one['name'].' '.$one['rate'].' %'] = $at === count($parts) - 1 ? round($tax - array_sum($all), 2) : round($tax * $one['rate'] / $rate, 2);
        }

        return $all;
    }

    /**
     * What people without a VAT number in other countries of the EU bought in a year, without tax, in euros. Above 10,000 the
     * tax of their country is due.
     *
     * @return array{sum: float, missing: list<string>}|null
     */
    public static function union(int $year): ?array
    {
        if (! ($home = Regions::home())) {
            return null;
        }
        $sum = 0.0;
        $missing = [];
        foreach (range(1, 4) as $quarter) {
            foreach ($year === now()->year && $quarter > now()->quarter ? [] : self::rows("$year-$quarter") as $one) {
                if ($one['number'] !== null || $one['country'] === $home || ! isset(Eu::RATES[$one['country']])) {
                    continue;
                }
                if (! ($rate = Rates::of($one['currency'], 'EUR'))) {
                    $missing[] = $one['currency'];

                    continue;
                }
                $sum += $one['net'] * $rate;
            }
        }

        return ['sum' => round($sum, 2), 'missing' => array_values(array_unique($missing))];
    }

    /** What came in from a state or a country in the last twelve months, without tax, in the money of the shop. Null when a rate is missing. */
    public static function year(string $country, string $area): ?float
    {
        $sum = 0.0;
        foreach (self::months() as $one) {
            if ($one['country'] !== $country || ($area !== '' && $one['area'] !== $area)) {
                continue;
            }
            if (! ($rate = Rates::of($one['currency'], (string) config('settings.default_currency')))) {
                return null;
            }
            $sum += $one['net'] * $rate;
        }

        return round($sum, 2);
    }

    private static function months(): array
    {
        return once(fn (): array => self::between(now()->subYear(), now()));
    }
}
