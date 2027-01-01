<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentRegions\Eu;
use Paymenter\Extensions\Others\BloxentRegions\Models\Business;
use Paymenter\Extensions\Others\BloxentRegions\Models\Paper;
use Paymenter\Extensions\Others\BloxentRegions\Refused;
use Paymenter\Extensions\Others\BloxentRegions\Regions;
use Paymenter\Extensions\Others\BloxentRegions\Vat;

/** Country, VAT number and papers: in the cart, and under the account. */
class Where extends Component
{
    #[Locked]
    public bool $cart = false;

    public string $country = '';

    /** The state, where a country has taxes by state. */
    public string $area = '';

    public bool $company = false;

    public string $number = '';

    /** @var array<int, bool> */
    public array $yes = [];

    public function mount(bool $cart = false): void
    {
        $this->cart = $cart;
        $this->country = (string) Regions::country(Auth::user());
        $this->area = (string) Regions::area(Auth::user())?->id;
        if ($one = $this->business()) {
            $this->company = true;
            $this->number = Vat::prefix($one->country).$one->number;
        }
        $missing = Regions::missing(Auth::user())->pluck('id')->all();
        foreach (Regions::papers(Regions::cart(), Auth::user()) as $paper) {
            $this->yes[$paper->id] = ! in_array($paper->id, $missing, true);
        }
    }

    private function business(): ?Business
    {
        return Auth::check() ? Business::where('user_id', Auth::id())->first() : null;
    }

    public function updatedCountry(): void
    {
        $this->area = '';
    }

    public function updatedYes(mixed $value, string|int $id): void
    {
        $yes = (array) session('bxregions.yes', []);
        $paper = Paper::with('now')->find((int) $id);
        unset($yes[(int) $id]);
        if ($value && $paper?->now) {
            $yes[$paper->id] = $paper->now->id;
        }
        session(['bxregions.yes' => $yes]);
    }

    public function save()
    {
        $this->resetErrorBag();
        $areas = Regions::areas($this->country);
        if ($areas->isNotEmpty() && ! $areas->contains('id', (int) $this->area)) {
            return $this->addError('area', __('bxregions::t.need_area'));
        }
        try {
            Regions::live(Auth::user(), $this->country, $areas->isNotEmpty() ? (int) $this->area : null);
        } catch (Refused $why) {
            return $this->addError('country', __('bxregions::t.'.$why->getMessage()));
        }
        if (! Auth::check() || ! $this->company || ! $this->mayName()) {
            Auth::check() && $this->business()?->delete();
        } else {
            try {
                $one = Vat::put(Auth::user(), $this->country, $this->number);
            } catch (Refused $why) {
                return $this->addError('number', __('bxregions::t.'.$why->getMessage()));
            }
            if ($one->state === 'bad') {
                return $this->addError('number', __('bxregions::t.number_bad'));
            }
        }
        Regions::changed();
        $this->notify(__('bxregions::t.kept'));

        // The prices beside it are other ones now.
        return $this->redirect($this->cart ? route('cart') : route('bxregions.mine'), navigate: true);
    }

    /** Only where a number changes something. */
    private function mayName(): bool
    {
        return Regions::home() !== null && isset(Eu::RATES[$this->country]);
    }

    public function render()
    {
        $view = view('bxregions::where', ['names' => Regions::names(), 'areas' => Regions::areas($this->country), 'free' => Regions::free(Auth::user()), 'mayName' => Auth::check() && $this->mayName(), 'business' => $this->business(), 'reverse' => Regions::reverse(Auth::user()) !== null, 'papers' => $this->cart ? Regions::papers(Regions::cart(), Auth::user()) : collect(), 'refuses' => $this->cart ? Regions::refuses(Auth::user(), Regions::cart()) : null]);

        return $this->cart ? $view : $view->layoutData(['title' => __('bxregions::t.menu'), 'sidebar' => true]);
    }
}
