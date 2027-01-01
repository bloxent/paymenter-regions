<div @class(['bx', 'bx-page' => ! $cart])>
    @include('bxregions::kit')
    @if (! $cart) <h1 class="bx-title">{{ __('bxregions::t.menu') }}</h1> @endif
    @if ($refuses) <p class="bx-box" role="status"><span class="bx-state is-bad">{{ __("bxregions::t.$refuses[0]", $refuses[1]) }}</span></p> @endif
    <form class="bx-box bx-stack" wire:submit="save">
        <h2 class="bx-head">{{ __('bxregions::t.where') }}</h2>
        <div class="bx-stack" style="max-width: 28rem">
        <x-form.select name="country" :label="__('bxregions::t.country')" required wire:model.live="country">
            <option value="" disabled>{{ __('bxregions::t.choose') }}</option>
            @foreach ($names as $code => $name) <option value="{{ $code }}">{{ $name }}</option> @endforeach
        </x-form.select>
        @if ($areas->isNotEmpty())
            <x-form.select name="area" :label="__('bxregions::t.area')" required wire:model="area" wire:key="area-{{ $country }}">
                <option value="" disabled>{{ __('bxregions::t.choose_area') }}</option>
                @foreach ($areas as $one) <option value="{{ $one->id }}">{{ $one->name }}</option> @endforeach
            </x-form.select>
        @endif
        @if ($free) <p class="bx-state is-good">{{ $free->until ? __('bxregions::t.free_until', ['day' => $free->until->isoFormat('LL')]) : __('bxregions::t.free') }}</p> @endif
        @if ($mayName)
            <label class="bx-row" style="gap: .6rem; flex-wrap: nowrap"><input type="checkbox" wire:model.live="company"> <span>{{ __('bxregions::t.company') }}</span></label>
            @if ($company)
                <x-form.input name="number" :label="__('bxregions::t.number')" wire:model="number" maxlength="20" autocomplete="off" required dir="ltr" />
                @if ($business) <p class="bx-state {{ ['good' => 'is-good', 'bad' => 'is-bad'][$business->state] ?? 'is-wait' }}">{{ $business->state === 'good' ? ($reverse ? __('bxregions::t.number_reverse') : __('bxregions::t.number_good')) : __("bxregions::t.number_$business->state") }}</p> @endif
            @endif
        @endif
        </div>
        <div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('bxregions::t.keep') }}</x-button.primary></div>
    </form>
    @if ($papers->isNotEmpty())
        <section class="bx-box bx-stack"><h2 class="bx-head">{{ __('bxregions::t.before') }}</h2>
            @foreach ($papers as $one) <label class="bx-row" style="gap: .6rem; flex-wrap: nowrap; align-items: start" wire:key="paper-{{ $one->id }}"><input type="checkbox" style="margin-top: .25rem" wire:model.live="yes.{{ $one->id }}"> <span style="overflow-wrap: anywhere">{{ $one->says ?: $one->name }} <a class="bx-link" href="{{ $one->url() }}" target="_blank" rel="noopener">{{ __('bxregions::t.read') }}</a></span></label> @endforeach
        </section>
    @endif
</div>
