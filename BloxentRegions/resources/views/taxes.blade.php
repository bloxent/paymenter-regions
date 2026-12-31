<x-filament-panels::page>
<style>
.bxr { --ink: var(--gray-950); --soft: var(--gray-600); --box: #fff; --line: var(--gray-200); display: grid; gap: 1rem; color: var(--ink); }
.dark .bxr { --ink: #fff; --soft: var(--gray-400); --box: var(--gray-900); --line: var(--gray-800); }
.bxr-box { background: var(--box); border: 1px solid var(--line); border-radius: .75rem; padding: 1.25rem; min-width: 0; overflow-x: auto; } .bxr h2 { font-weight: 600; } .bxr p { color: var(--soft); font-size: .875rem; line-height: 1.5; max-width: 60rem; }
.bxr select { background: var(--box); color: var(--ink); border: 1px solid var(--line); border-radius: .5rem; padding: .5rem 2.25rem .5rem .75rem; font-size: .875rem; }
.bxr table { width: 100%; margin-top: .75rem; font-size: .875rem; font-variant-numeric: tabular-nums; } .bxr th { font-weight: 500; color: var(--soft); } .bxr :is(th, td) { padding: .55rem .75rem; text-align: end; white-space: nowrap; border-bottom: 1px solid var(--line); } .bxr :is(th, td):first-child { text-align: start; padding-inline-start: 0; } .bxr tr:last-child td { border-bottom: 0; }
</style>
<div class="bxr">
    <div><select wire:model.live="quarter" aria-label="Quarter">@foreach ($quarters as $key => $word) <option value="{{ $key }}" @selected($key === $chosen)>{{ $word }}</option> @endforeach</select></div>
    @forelse ($parts as $head => $rows)
        <div class="bxr-box"><h2>{{ $head }}</h2>
            <table><thead><tr><th>Country</th>@if ($rows->first()['number']) <th>VAT number</th> @endif<th>Rate</th><th>With tax</th><th>Tax</th><th>Without</th><th>Money</th></tr></thead>
                <tbody>@foreach ($rows as $one) <tr><td>{{ $names[$one['country']] ?? 'Not said' }}</td>@if ($one['number']) <td>{{ $one['number'] }}</td> @endif<td>{{ $one['rate'] }} %</td><td>{{ number_format($one['gross'], 2) }}</td><td>{{ number_format($one['tax'], 2) }}</td><td>{{ number_format($one['net'], 2) }}</td><td>{{ $one['currency'] }}</td></tr> @endforeach</tbody></table></div>
    @empty
        <div class="bxr-box"><h2>Nothing came in</h2><p>No payments in this quarter.</p></div>
    @endforelse
    <p>By the day the money came. What was paid back is taken off in the quarter of the payment. Money that was put into an account counts when it is spent. This helps you with your tax return, it is not one.</p>
</div>
</x-filament-panels::page>
