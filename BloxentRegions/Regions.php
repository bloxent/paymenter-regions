<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Classes\Cart;
use App\Classes\Settings;
use App\Helpers\ExtensionHelper;
use App\Models\CustomProperty;
use App\Models\Plan;
use App\Models\Price;
use App\Models\Property;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Paymenter\Extensions\Others\BloxentRegions\Models\Business;
use Paymenter\Extensions\Others\BloxentRegions\Models\Area;
use Paymenter\Extensions\Others\BloxentRegions\Models\Paper;
use Paymenter\Extensions\Others\BloxentRegions\Models\Person;
use Paymenter\Extensions\Others\BloxentRegions\Models\Region;

/** Where somebody is, and what that means. */
class Regions
{
    public static function config(string $name): mixed
    {
        return once(fn () => ExtensionHelper::getExtension('other', 'BloxentRegions')->config($name));
    }

    /** The country of the shop, when it is in the EU. */
    public static function home(): ?string
    {
        $home = (string) self::config('home');

        return isset(Eu::RATES[$home]) ? $home : null;
    }

    /** Paymenter keeps what it found for the whole request. */
    public static function changed(): void
    {
        Once::flush();
    }

    /** @return array<string, string> in the language of the page */
    public static function names(): array
    {
        $names = (array) trans('bxregions::countries');
        asort($names);

        return array_intersect_key($names, config('app.countries', []));
    }

    public static function code(?string $said): ?string
    {
        $code = $said === null ? null : (array_search($said, config('app.countries', []), true) ?: strtoupper($said));

        return $code && isset(config('app.countries')[$code]) ? $code : null;
    }

    /** What somebody said about themself. */
    public static function said(User $user): ?string
    {
        return self::code($user->properties()->where('key', 'country')->value('value'));
    }

    /** What the server in front of the shop saw. Only when the owner says there is one. */
    public static function seen(): ?string
    {
        $header = (string) self::config('header');

        return $header === '' ? null : self::code(request()->header($header));
    }

    public static function country(?User $user = null): ?string
    {
        return ($user ? self::said($user) : null) ?? self::code(request()->hasSession() ? session('bxregions.country') : null) ?? self::seen();
    }

    public static function of(?string $country): ?Region
    {
        $all = Region::orderBy('sort')->orderBy('id')->get();

        return $all->first(fn (Region $one): bool => $country !== null && in_array($country, $one->countries, true)) ?? $all->first(fn (Region $one): bool => in_array(Region::REST, $one->countries, true));
    }

    /** Money and language of the region, as long as nobody chose others. */
    public static function dress(?string $country, bool $chosen = false): void
    {
        $region = self::of($country);
        if ($region?->currency && ($chosen || ! session()->has('currency')) && Price::where('currency_code', $region->currency)->whereNotNull('price')->exists() && Cart::items()->isEmpty()) {
            session(['currency' => $region->currency]);
            $cart = Cart::get();
            $cart->exists && $cart->update(['currency_code' => $region->currency]);
        }
        if ($region?->language && ! session()->has('locale') && in_array($region->language, (array) config('settings.allowed_languages', []), true)) {
            session(['locale' => $region->language]);
            app()->setLocale($region->language);
        }
    }

    /** Plans nobody can buy in this money. */
    public static function without(string $currency): int
    {
        return Plan::where('type', '!=', 'free')->where('priceable_type', (new Product)->getMorphClass())->whereDoesntHave('prices', fn ($price) => $price->where('currency_code', $currency)->whereNotNull('price'))->count();
    }

    /** @return Collection<int, Area> the states of a country that have taxes of their own */
    public static function areas(?string $country): Collection
    {
        return $country ? once(fn () => Area::where('country', $country)->where('code', '!=', '')->orderBy('name')->get()) : collect();
    }

    /** The state somebody lives in, as long as it is one of the country they said. */
    public static function area(?User $user): ?Area
    {
        $id = $user ? once(fn () => Person::where('user_id', $user->id)->value('area_id')) : null;
        $country = self::country($user);

        return self::areas($country)->firstWhere('id', (int) ($id ?? (request()->hasSession() ? session('bxregions.area') : 0)));
    }

    /** Somebody the team lets buy without tax. */
    public static function free(?User $user): ?Person
    {
        return $user ? once(fn () => Person::where('user_id', $user->id)->free()->first()) : null;
    }

    public static function live(?User $user, string $country, ?int $area = null): void
    {
        if (self::code($country) !== $country) {
            throw new Refused('country_wrong');
        }
        if ($user) {
            $field = CustomProperty::where(['key' => 'country', 'model' => User::class])->first();
            if ($field?->non_editable && ($now = self::said($user)) && $now !== $country) {
                throw new Refused('country_fixed');
            }
            Property::updateOrCreate(['key' => 'country', 'model_id' => $user->id, 'model_type' => $user->getMorphClass()], ['name' => $field?->name ?? 'Country', 'value' => config("app.countries.$country"), 'custom_property_id' => $field?->id]);
            $user->unsetRelation('properties');
            $there = $area ? Area::where('country', $country)->where('code', '!=', '')->find($area) : null;
            if ($there || Person::where('user_id', $user->id)->exists()) {
                Person::updateOrCreate(['user_id' => $user->id], ['area_id' => $there?->id]);
            }
        }
        session(['bxregions.country' => $country, 'bxregions.area' => $area]);
        self::changed();
        self::dress($country, true);
    }

    /** A company in another country of the EU pays the tax there itself. */
    public static function reverse(?User $user): ?Business
    {
        if (! $user || ! ($home = self::home())) {
            return null;
        }
        $one = Business::where(['user_id' => $user->id, 'state' => 'good'])->where('country', '!=', $home)->first();

        return $one && $one->country === self::said($user) ? $one : null;
    }

    /**
     * Paymenter asks for a rate by country alone. Here it hears who it is for.
     *
     * The only place that asks is Settings::tax(). Should that ever change, everybody pays the normal tax.
     *
     * @return array{?User}|null
     */
    public static function asks(): ?array
    {
        foreach (debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 60) as $step) {
            if (($step['class'] ?? null) === Settings::class && $step['function'] === 'tax') {
                return [($step['args'][0] ?? null) ?: Auth::user()];
            }
        }

        return null;
    }

    public static function rate(Builder $query): void
    {
        if (! ($who = self::asks())) {
            return;
        }
        if (self::reverse($who[0]) || self::free($who[0])) {
            $query->whereRaw('1 = 0');
        } elseif (! $who[0] && ($country = self::country())) {
            $query->orWhere('country', $country)->orderByRaw("country = 'all'");
        }
    }

    /** @return Collection<int, Paper> what must be agreed to for these products */
    public static function papers(array $products, ?User $user): Collection
    {
        return Paper::where('is_on', true)->with('now')->orderBy('sort')->orderBy('id')->get()->filter(fn (Paper $one): bool => $one->asks($products, $user && self::reverse($user) !== null))->values();
    }

    /** @return Collection<int, Paper> new words for people who are here already */
    public static function open(User $user): Collection
    {
        $has = $user->services()->whereIn('status', ['active', 'suspended'])->pluck('product_id')->map(intval(...))->all();
        if (! $has) {
            return collect();
        }
        $yes = DB::table('ext_bloxent_regions_yes')->where('user_id', $user->id)->pluck('version_id')->flip();

        return self::papers($has, $user)->filter(fn (Paper $one): bool => $one->again && ! isset($yes[$one->now->id]))->values();
    }

    public static function agree(User $user, Paper $paper, ?int $order = null): void
    {
        DB::table('ext_bloxent_regions_yes')->insert(['version_id' => $paper->now->id, 'user_id' => $user->id, 'order_id' => $order, 'says' => $paper->says ?: $paper->name, 'at' => now()]);
    }

    /** @return array<int, int> products in the cart */
    public static function cart(): array
    {
        return Cart::items()->map(fn ($item): int => (int) $item->product->id)->unique()->values()->all();
    }

    /** Papers in the cart nobody ticked yet. A tick is for the words that were there. */
    public static function missing(?User $user): Collection
    {
        $yes = (array) session('bxregions.yes', []);

        return self::papers(self::cart(), $user)->reject(fn (Paper $one): bool => ($yes[$one->id] ?? null) === $one->now->id);
    }

    /** @return array{string, array<string, string>}|null why somebody cannot buy this here */
    public static function refuses(?User $user, array $products): ?array
    {
        $country = self::country($user);
        $region = self::of($country);
        if ($region?->closed) {
            return ['closed', ['country' => self::names()[$country] ?? __('bxregions::t.there')]];
        }
        $without = array_intersect(array_map(intval(...), $region?->without ?? []), $products);

        return $without ? ['without', ['product' => Product::whereIn('id', $without)->pluck('name')->join(', '), 'country' => self::names()[$country] ?? __('bxregions::t.there')]] : null;
    }
}
