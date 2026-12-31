<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Paymenter\Extensions\Others\BloxentRegions\Regions;

/** New words, on the dashboard of people who have something. */
class Again extends Component
{
    public function agree(int $id, int $version): void
    {
        // Only to what was on the page.
        $paper = Regions::open(Auth::user())->firstWhere('id', $id);
        if ($paper && $paper->now->id === $version) {
            Regions::agree(Auth::user(), $paper);
            $this->notify(__('bxregions::t.agreed'));
        }
    }

    public function render()
    {
        return view('bxregions::again', ['papers' => Regions::open(Auth::user())]);
    }
}
