<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Models\Currency;
use App\Models\Price;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Paymenter\Extensions\Others\BloxentRegions\Models\Area;
use Paymenter\Extensions\Others\BloxentRegions\Models\Follow;

/** Lets prices follow. A price somebody changed by hand is left alone from then on. */
class Following
{
    private const string WRITTEN = 'ext_bloxent_regions_written';

    /** More than this in one go is looked at by a person first. */
    public const int JUMP = 20;

    public const array EVERY = ['day' => 'Every day', 'week' => 'Once a week', 'month' => 'Once a month'];

    public const array STATES = ['new' => 'Not yet', 'same' => 'Hardly moved, prices stay', 'moved' => 'Written', 'none' => 'No rate for this money', 'jump' => 'Moved too far, have a look', 'gone' => 'This money is gone'];

    public static function due(): int
    {
        if (Regions::home() || Follow::where('is_on', true)->whereNull('own')->exists() || Area::whereNotNull('goal')->exists()) {
            Rates::keep();
        }
        $since = ['day' => now()->subDay(), 'week' => now()->subWeek(), 'month' => now()->subMonthNoOverflow()];
        // Half an hour of play, so that a clock that runs a little late does not lose a day.
        $all = Follow::where('is_on', true)->get()->filter(fn (Follow $one): bool => ! $one->looked_at || $one->looked_at->lte(($since[$one->every] ?? $since['day'])->copy()->addMinutes(30)));
        foreach ($all as $one) {
            try {
                self::run($one);
            } catch (\Throwable $why) {
                // One that fails does not keep the others waiting.
                Log::warning("Regions: prices in $one->to could not follow: ".$why->getMessage());
            }
        }

        return $all->count();
    }

    /** @return array{string, int} the state, and how many prices were written */
    public static function run(Follow $one, bool $sure = false): array
    {
        $end = function (string $state, int $many = 0, array $more = []) use ($one): array {
            $one->forceFill(['looked_at' => now(), 'state' => $state, 'many' => $many] + $more)->save();

            return [$state, $many];
        };
        if ($one->from === $one->to || Currency::whereIn('code', [$one->from, $one->to])->count() < 2) {
            return $end('gone');
        }
        $plain = $one->own ?: Rates::of($one->from, $one->to);
        if (! $plain) {
            return $end('none');
        }
        $rate = $plain * (1 + $one->extra / 100);
        $moved = $one->rate ? abs($rate / $one->rate - 1) * 100 : 0.0;
        if ($one->rate && $moved > self::JUMP && ! $sure) {
            return $end('jump');
        }
        // Plans that are new get their price even when the money hardly moved, at the rate of the others.
        $still = $one->rate && $moved < max($one->step, 0.0001) && ! $sure;
        $many = self::write($one, $still ? $one->rate : $rate, ! $still);

        return $end($still && ! $many ? 'same' : 'moved', $many, $still ? [] : ['rate' => $rate, 'moved_at' => now()]);
    }

    private static function write(Follow $one, float $rate, bool $change): int
    {
        $many = 0;
        DB::transaction(function () use ($one, $rate, $change, &$many): void {
            Price::where('currency_code', $one->from)->whereNotNull('plan_id')->whereNotNull('price')->chunkById(200, function ($all) use ($one, $rate, $change, &$many): void {
                $there = Price::where('currency_code', $one->to)->whereIn('plan_id', $all->pluck('plan_id'))->get()->keyBy('plan_id');
                $ours = DB::table(self::WRITTEN)->whereIn('price_id', $there->pluck('id'))->get()->keyBy('price_id');
                foreach ($all as $old) {
                    $with = ['price' => Money::turn((float) $old->price, $rate, (string) $one->ending), 'setup_fee' => $old->setup_fee === null ? null : Money::turn((float) $old->setup_fee, $rate, (string) $one->ending)];
                    $now = $there[$old->plan_id] ?? null;
                    if (! $now) {
                        $now = Price::create(['plan_id' => $old->plan_id, 'currency_code' => $one->to] + $with);
                    } else {
                        if (! $change || ! self::mine($now, $ours[$now->id] ?? null) || self::same($now, $with)) {
                            continue;
                        }
                        $now->update($with);
                    }
                    self::mark($now, $with);
                    $many++;
                }
            });
        });

        return $many;
    }

    /** Written by us, and not touched since. */
    private static function mine(Price $now, ?object $ours): bool
    {
        return $ours !== null && self::same($now, ['price' => $ours->price, 'setup_fee' => $ours->setup_fee]);
    }

    private static function same(Price $now, array $with): bool
    {
        return round((float) $now->price, 2) === round((float) $with['price'], 2) && round((float) $now->setup_fee, 2) === round((float) $with['setup_fee'], 2);
    }

    private static function mark(Price $one, array $with): void
    {
        DB::table(self::WRITTEN)->updateOrInsert(['price_id' => $one->id], $with);
    }

    /** From now on all prices in this money follow, those written by hand too. */
    public static function take(Follow $one): int
    {
        $all = Price::where('currency_code', $one->to)->whereNotNull('price')->whereIn('plan_id', Price::where('currency_code', $one->from)->whereNotNull('price')->select('plan_id'))->get();
        foreach ($all as $price) {
            self::mark($price, ['price' => $price->price, 'setup_fee' => $price->setup_fee]);
        }

        return $all->count();
    }

    /** Prices in this money that somebody wrote by hand. */
    public static function byHand(Follow $one): int
    {
        $all = Price::where('currency_code', $one->to)->whereNotNull('price')->whereIn('plan_id', Price::where('currency_code', $one->from)->whereNotNull('price')->select('plan_id'))->get();
        $ours = DB::table(self::WRITTEN)->whereIn('price_id', $all->pluck('id'))->get()->keyBy('price_id');

        return $all->reject(fn (Price $price): bool => self::mine($price, $ours[$price->id] ?? null))->count();
    }
}
