<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Models\Price;
use Illuminate\Support\Facades\DB;

/** The same prices in another money. */
class Money
{
    public const array ENDINGS = ['' => 'As it comes', '99' => 'The nearest .99', '50' => 'The nearest half', '0' => 'The nearest whole number'];

    public static function turn(float $price, float $rate, string $ending): float
    {
        $new = $price * $rate;
        if ($price <= 0) {
            return 0.0;
        }

        return match ($ending) {
            '99' => max(0.99, round($new + 0.01) - 0.01),
            '50' => max(0.5, round($new * 2) / 2),
            '0' => max(1.0, round($new)),
            default => max(0.01, round($new, 2)),
        };
    }

    /** @return array{int, int} new, and changed */
    public static function write(string $from, string $to, float $rate, string $ending, bool $change): array
    {
        $new = $changed = 0;
        DB::transaction(function () use ($from, $to, $rate, $ending, $change, &$new, &$changed): void {
            foreach (Price::where('currency_code', $from)->whereNotNull('plan_id')->whereNotNull('price')->get() as $old) {
                $with = ['price' => self::turn((float) $old->price, $rate, $ending), 'setup_fee' => $old->setup_fee === null ? null : self::turn((float) $old->setup_fee, $rate, $ending)];
                $one = Price::where(['plan_id' => $old->plan_id, 'currency_code' => $to])->first();
                if (! $one) {
                    Price::create(['plan_id' => $old->plan_id, 'currency_code' => $to] + $with);
                    $new++;
                } elseif ($change) {
                    $one->update($with);
                    $changed++;
                }
            }
        });

        return [$new, $changed];
    }
}
