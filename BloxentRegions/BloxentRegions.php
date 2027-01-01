<?php

namespace Paymenter\Extensions\Others\BloxentRegions;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Exceptions\DisplayException;
use App\Helpers\ExtensionHelper;
use App\Livewire\Cart;
use App\Livewire\Dashboard;
use App\Models\CustomProperty;
use App\Models\InvoiceSnapshot;
use App\Models\Order;
use App\Models\TaxRate;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentRegions\Livewire\Again;
use Paymenter\Extensions\Others\BloxentRegions\Livewire\Where;
use Paymenter\Extensions\Others\BloxentRegions\Livewire\Words;
use Paymenter\Extensions\Others\BloxentRegions\Models\Area;
use Paymenter\Extensions\Others\BloxentRegions\Models\Business;
use Paymenter\Extensions\Others\BloxentRegions\Models\Follow;
use Paymenter\Extensions\Others\BloxentRegions\Models\Paper;
use Paymenter\Extensions\Others\BloxentRegions\Models\Person;
use Paymenter\Extensions\Others\BloxentRegions\Models\Region;
use Paymenter\Extensions\Others\BloxentRegions\Models\Yes;

use function Livewire\on;

#[ExtensionMeta(
    name: 'Regions',
    description: 'Money, language, tax and terms by country and state, prices that follow the exchange rate, and VAT numbers checked at the register of the EU.',
    version: '1.1.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-regions',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48bWFzayBpZD0iciI+PHJlY3Qgd2lkdGg9IjEyOCIgaGVpZ2h0PSIxMjgiIGZpbGw9IiNmZmYiLz48cGF0aCBkPSJNODYgMTE4QzcwIDk4IDYxIDg3IDYxIDczYTI1IDI1IDAgMCAxIDUwIDBDMTExIDg3IDEwMiA5OCA4NiAxMThaIiBmaWxsPSIjMDAwIiBzdHJva2U9IiMwMDAiIHN0cm9rZS13aWR0aD0iMTUiIHN0cm9rZS1saW5lam9pbj0icm91bmQiLz48L21hc2s+PGcgbWFzaz0idXJsKCNyKSI+PGNpcmNsZSBjeD0iNTYiIGN5PSI1NiIgcj0iNDYiIGZpbGw9IiM4RTg3RTAiLz48cGF0aCBkPSJNMzQgMjZDNDYgMTggNjAgMjQgNTcgMzNTNDAgNDAgMzggNTBTMjIgNTMgMjAgNDVTMjUgMzEgMzQgMjZaIiBmaWxsPSIjRUFFNkZDIi8+PHBhdGggZD0iTTI4IDcwQzM4IDY2IDUwIDcyIDQ3IDgwUzM3IDk2IDMwIDg4UzIwIDc0IDI4IDcwWiIgZmlsbD0iIzU3NTE5OSIvPjxwYXRoIGQ9Ik03NCAyNEM4MiAyMiA5MiAzNCA5MCA0MlM3NCA0MiA3MiAzNlM2OCAyNiA3NCAyNFoiIGZpbGw9IiM1NzUxOTkiLz48L2c+PHBhdGggZD0iTTg2IDExOEM3MCA5OCA2MSA4NyA2MSA3M2EyNSAyNSAwIDAgMSA1MCAwQzExMSA4NyAxMDIgOTggODYgMTE4WiIgZmlsbD0iI0YyQUI2MiIvPjxjaXJjbGUgY3g9Ijg2IiBjeT0iNzMiIHI9IjkiIGZpbGw9IiM3QTRBMUMiLz48L3N2Zz4=',
)]
class BloxentRegions extends Extension
{
    private const string PATH = 'extensions/Others/BloxentRegions/database/migrations';

    /** Only the cart shows the boxes to tick. Other ways to an order do not ask for them. */
    private bool $buys = false;

    public function getConfig($values = []): array
    {
        return [
            ['name' => 'home', 'type' => 'select', 'label' => 'Where your company is', 'options' => ['' => 'Not in the EU'] + Eu::names(), 'required' => false, 'description' => 'Companies in other countries of the EU then pay no tax to you, once their number was checked.'],
            ['name' => 'number', 'type' => 'text', 'label' => 'Your own VAT number', 'required' => false, 'description' => 'With it you get a proof for every number you checked.'],
            ['name' => 'note', 'type' => 'text', 'label' => 'What stands on bills without tax', 'default' => 'Reverse charge: VAT is to be paid by the recipient.', 'required' => false],
            ['name' => 'need', 'type' => 'checkbox', 'label' => 'Nobody buys without a country', 'default' => true, 'required' => false],
            ['name' => 'header', 'type' => 'text', 'label' => 'Name of the header with the country of a visitor', 'placeholder' => 'CF-IPCountry', 'required' => false, 'description' => 'Only if a service in front of your shop sets it, like Cloudflare with CF-IPCountry. Empty: people choose their country themselves.'],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxregions', __DIR__.'/resources/views');
        Lang::addNamespace('bxregions', __DIR__.'/lang');
        Livewire::component('bxregions.where', Where::class);
        Livewire::component('bxregions.again', Again::class);
        Livewire::component('bxregions.words', Words::class);
        foreach ([Region::class, Paper::class, Business::class, Yes::class, Area::class, Person::class, Follow::class] as $one) {
            Gate::policy($one, RegionsPolicy::class);
        }
        Event::listen('permissions', fn (): array => ['admin.bxregions.view' => 'View regions, papers, companies and taxes by country', 'admin.bxregions.update' => 'Change regions and papers, write tax rates and prices']);
        ExtensionHelper::registerMiddleware(Welcome::class);

        Route::middleware(['web', 'auth'])->get('/account/region', Where::class)->name('bxregions.mine');
        Route::middleware('web')->get('/terms/{paper}', Words::class)->whereNumber('paper')->name('bxregions.paper');
        Event::listen('navigation.account', fn (): array => ['name' => __('bxregions::t.menu'), 'url' => route('bxregions.mine'), 'icon' => 'ri-map-pin', 'params' => [], 'priority' => 12]);

        TaxRate::addGlobalScope('bxregions', Regions::rate(...));
        Event::listen('eloquent.retrieved: '.TaxRate::class, Split::found(...));
        Event::listen('eloquent.retrieved: '.InvoiceSnapshot::class, Split::load(...));
        Event::listen('eloquent.creating: '.InvoiceSnapshot::class, function (InvoiceSnapshot $kept): void {
            Split::keep($kept);
            if ($why = Regions::free($kept->invoice?->user)?->why) {
                $kept->properties = ($kept->properties ?? []) + ['bxregions_note' => $why];
            }
            if ($one = Regions::reverse($kept->invoice?->user)) {
                $kept->properties = ($kept->properties ?? []) + ['vat_number' => Vat::prefix($one->country).$one->number, 'bxregions_note' => (string) ($this->config('note') ?: 'Reverse charge')];
            }
        });

        on('call', function ($component, $method): void {
            if ($component instanceof Cart) {
                $this->buys = $method === 'checkout';
            }
        });
        Event::listen('eloquent.creating: '.Order::class, $this->allow(...));
        Event::listen('eloquent.created: '.Order::class, $this->prove(...));

        on('render', fn ($component) => match (true) {
            $component instanceof Cart && \App\Classes\Cart::items()->isNotEmpty() => function (string $html, callable $replace): void {
                if (($at = strrpos($html, '</')) !== false) {
                    $replace(substr($html, 0, $at).view('bxregions::in-cart')->render().substr($html, $at));
                }
            },
            $component instanceof Dashboard && Auth::check() && Regions::open(Auth::user())->isNotEmpty() => function (string $html, callable $replace): void {
                if (preg_match('/^\s*<[a-z][^>]*>/i', $html, $start)) {
                    $replace($start[0].view('bxregions::on-dashboard')->render().substr($html, strlen($start[0])));
                }
            },
            default => null,
        });

        if (app()->runningInConsole()) {
            Schedule::call(fn () => Vat::look())->name('bxregions-numbers')->hourly()->withoutOverlapping(30)->onOneServer();
            Schedule::call(fn () => Following::due())->name('bxregions-prices')->hourlyAt(25)->withoutOverlapping(30)->onOneServer();
        }

        Event::listen('bxguard.data', fn (User $user): array => ['regions' => ['company' => ($one = Business::where('user_id', $user->id)->first()) ? ['number' => Vat::prefix($one->country).$one->number, 'name' => $one->name, 'state' => $one->state] : null, 'state' => Person::where('user_id', $user->id)->first()?->area?->name, 'agreed' => DB::table('ext_bloxent_regions_yes')->where('user_id', $user->id)->orderBy('at')->get(['says', 'at'])->all()]]);
        Event::listen('bxguard.forget', function (User $user): void {
            Business::where('user_id', $user->id)->delete();
            Person::where('user_id', $user->id)->delete();
        });
    }

    private function allow(Order $order): void
    {
        $user = Auth::user();
        // The team and the clock may make orders for anybody.
        if (! $user || (int) $order->user_id !== $user->id) {
            return;
        }
        $products = Regions::cart();
        if ($why = Regions::refuses($user, $this->buys ? $products : [])) {
            throw new DisplayException(__("bxregions::t.$why[0]", $why[1]));
        }
        if (! $this->buys) {
            return;
        }
        if (($this->config('need') ?? true) && ! Regions::said($user)) {
            throw new DisplayException(__('bxregions::t.need'));
        }
        if (($this->config('need') ?? true) && Regions::areas(Regions::said($user))->isNotEmpty() && ! Regions::area($user)) {
            throw new DisplayException(__('bxregions::t.need_area'));
        }
        if (Regions::missing($user)->isNotEmpty()) {
            throw new DisplayException(__('bxregions::t.tick'));
        }
    }

    private function prove(Order $order): void
    {
        if (! $this->buys || (int) $order->user_id !== Auth::id()) {
            return;
        }
        $one = Regions::reverse(Auth::user());
        DB::table('ext_bloxent_regions_proofs')->insert(['order_id' => $order->id, 'country' => Regions::said(Auth::user()), 'seen' => Regions::seen(), 'number' => $one ? Vat::prefix($one->country).$one->number : null, 'proof' => $one?->proof, 'created_at' => now(), 'updated_at' => now()]);
        foreach (Regions::papers(Regions::cart(), Auth::user()) as $paper) {
            Regions::agree(Auth::user(), $paper, $order->id);
        }
        // The next order asks again.
        DB::afterCommit(fn () => session()->forget('bxregions.yes'));
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
        // Paymenter reads the tax by this field. Shops that threw it away get it back.
        CustomProperty::firstOrCreate(['key' => 'country', 'model' => User::class], ['name' => 'Country', 'type' => 'select', 'non_editable' => false, 'required' => false, 'show_on_invoice' => true, 'allowed_values' => array_values(array_slice(config('app.countries', []), 1)), 'validation' => 'string|max:255']);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
