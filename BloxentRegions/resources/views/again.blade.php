<div class="bx">
    @include('bxregions::kit')
    @if ($papers->isNotEmpty())
        <section class="bx-box bx-stack"><div class="bx-stack is-close"><h2 class="bx-head">{{ __('bxregions::t.again') }}</h2><p class="bx-quiet">{{ __('bxregions::t.again_more') }}</p></div>
            <ul class="bx-list">@foreach ($papers as $one) <li class="bx-row is-apart" wire:key="paper-{{ $one->id }}"><a class="bx-link" href="{{ $one->url() }}" target="_blank" rel="noopener">{{ $one->name }}</a><button type="button" class="bx-link" style="font-weight: 600" wire:click="agree({{ $one->id }}, {{ $one->now->id }})">{{ __('bxregions::t.agree') }}</button></li> @endforeach</ul></section>
    @endif
</div>
