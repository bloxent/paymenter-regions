<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Helpers\NotificationHelper;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Paymenter\Extensions\Others\BloxentRegions\Models\Business;
use Throwable;

/** VAT numbers, asked for at the register of the EU (VIES). Nobody is believed without its answer. */
class Vat
{
    private const string AT = 'https://ec.europa.eu/taxation_customs/vies/rest-api/check-vat-number';

    /** Without spaces, dots and the letters of the country. */
    public static function clean(string $country, string $number): string
    {
        $number = strtoupper(preg_replace('/[^A-Za-z0-9+*]/', '', $number));

        return str_starts_with($number, self::prefix($country)) ? substr($number, 2) : $number;
    }

    /** Greece has other letters here than everywhere else. */
    public static function prefix(string $country): string
    {
        return $country === 'GR' ? 'EL' : $country;
    }

    public static function put(User $user, string $country, string $number): Business
    {
        $number = self::clean($country, $number);
        if (! isset(Eu::RATES[$country]) || ! preg_match('/^[A-Z0-9+*]{2,12}$/', $number)) {
            throw new Refused('number_wrong');
        }
        if (! RateLimiter::attempt("bxregions-number:$user->id", 10, fn (): bool => true, 3600)) {
            throw new Refused('number_slow');
        }
        $one = Business::firstOrNew(['user_id' => $user->id]);
        if (! $one->exists || $one->country !== $country || $one->number !== $number || $one->state === 'bad') {
            $one->forceFill(['country' => $country, 'number' => $number, 'state' => 'wait', 'name' => null, 'proof' => null, 'good_at' => null])->save();
        }

        return self::ask($one);
    }

    /** An answer changes the state. Silence changes nothing. */
    public static function ask(Business $one): Business
    {
        $home = Regions::home();
        $own = $home ? self::clean($home, (string) Regions::config('number')) : '';
        try {
            $said = Http::timeout(12)->acceptJson()->post(self::AT, ['countryCode' => self::prefix($one->country), 'vatNumber' => $one->number] + ($own !== '' ? ['requesterMemberStateCode' => self::prefix($home), 'requesterNumber' => $own] : []));
            $valid = $said->successful() ? $said->json('valid') : null;
        } catch (Throwable) {
            $valid = null;
        }
        $one->asked_at = now();
        if (is_bool($valid)) {
            $was = $one->state;
            $name = trim((string) $said->json('name'));
            $one->forceFill(['state' => $valid ? 'good' : 'bad'] + ($valid ? ['good_at' => now(), 'proof' => mb_substr((string) $said->json('requestIdentifier'), 0, 40) ?: null, 'name' => $name === '' || $name === '---' ? null : mb_substr($name, 0, 255)] : []));
            if (! $valid && $was === 'good' && $one->user) {
                NotificationHelper::sendNotification('bxregions_number', ['number' => self::prefix($one->country).$one->number], $one->user);
            }
        }
        $one->save();
        Regions::changed();

        return $one;
    }

    /** Those we got no answer for, every hour. Good ones once a month. */
    public static function look(): int
    {
        $many = 0;
        foreach (Business::where(fn ($query) => $query->where('state', 'wait')->where('asked_at', '<', now()->subHour()))->orWhere(fn ($query) => $query->where('state', 'good')->where('good_at', '<', now()->subDays(30))->where('asked_at', '<', now()->subDay()))->orderBy('asked_at')->limit(40)->get() as $one) {
            self::ask($one);
            $many++;
        }

        return $many;
    }
}
