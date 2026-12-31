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

    /** @return list<array{country: string, rate: float, number: ?string, currency: string, gross: float, tax: float, net: float}> */
    public static function rows(string $quarter): array
    {
        [$year, $n] = array_map(intval(...), explode('-', $quarter)) + [0, 1];
        $from = Carbon::create($year, ($n - 1) * 3 + 1, 1)->startOfDay();
        $rows = [];
        $all = InvoiceTransaction::where('status', InvoiceTransactionStatus::Succeeded)->whereBetween('created_at', [$from, $from->copy()->endOfQuarter()])
            // Money put into an account is taxed when it is spent, not twice.
            ->whereHas('invoice', fn ($invoice) => $invoice->whereDoesntHave('items', fn ($item) => $item->where('reference_type', Credit::class)))
            ->with('invoice.snapshot');
        foreach ($all->lazyById(500) as $one) {
            $kept = $one->invoice->snapshot;
            $rate = (float) ($kept?->tax_rate ?? 0);
            $number = $kept?->properties['vat_number'] ?? null;
            $country = $kept?->tax_country && $kept->tax_country !== 'all' ? $kept->tax_country : (Regions::code($kept?->properties['country'] ?? null) ?? '');
            $gross = (float) $one->amount - (float) $one->refunded_amount;
            $key = "$country|$rate|$number|{$one->invoice->currency_code}";
            $rows[$key] ??= ['country' => $country, 'rate' => $rate, 'number' => $number, 'currency' => $one->invoice->currency_code, 'gross' => 0.0, 'tax' => 0.0, 'net' => 0.0];
            $rows[$key]['gross'] += $gross;
        }
        foreach ($rows as &$row) {
            $row['gross'] = round($row['gross'], 2);
            $row['tax'] = round($row['gross'] - $row['gross'] / (1 + $row['rate'] / 100), 2);
            $row['net'] = round($row['gross'] - $row['tax'], 2);
        }
        ksort($rows);

        return array_values($rows);
    }
}
