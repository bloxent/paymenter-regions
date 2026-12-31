<div class="bx bx-page bx-text">
    @include('bxregions::kit')
    <h1 class="bx-title">{{ $paper->name }}</h1>
    <article class="bx-box bx-prose">{!! \Illuminate\Support\Str::markdown((string) $paper->now->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</article>
    <p class="bx-quiet">{{ __('bxregions::t.since', ['day' => $paper->now->created_at->isoFormat('LL')]) }}</p>
</div>
