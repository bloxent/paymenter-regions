<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Livewire;

use App\Livewire\Component;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentRegions\Models\Paper;

/** One paper, to read. */
class Words extends Component
{
    #[Locked]
    public Paper $paper;

    public function mount(Paper $paper)
    {
        abort_unless($paper->is_on && $paper->now, 404);
        $this->paper = $paper;
        if ($paper->now->link) {
            return $this->redirect($paper->now->link);
        }
    }

    public function render()
    {
        return view('bxregions::paper')->layoutData(['title' => $this->paper->name]);
    }
}
