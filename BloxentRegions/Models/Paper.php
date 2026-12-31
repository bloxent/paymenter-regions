<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Something people agree to before they buy. */
class Paper extends Model
{
    protected $table = 'ext_bloxent_regions_papers';

    protected $guarded = [];

    protected $casts = ['products' => 'array', 'consumers' => 'boolean', 'again' => 'boolean', 'is_on' => 'boolean'];

    public function versions(): HasMany
    {
        return $this->hasMany(Version::class);
    }

    public function now(): HasOne
    {
        return $this->hasOne(Version::class)->latestOfMany('number');
    }

    /** Other words are another version. The old one stays for those who agreed to it. */
    public function write(?string $body, ?string $link): Version
    {
        $now = $this->now()->first();
        if ($now && trim((string) $now->body) === trim((string) $body) && (string) $now->link === (string) $link) {
            return $now;
        }

        return $this->versions()->create(['number' => ($now?->number ?? 0) + 1, 'body' => $body, 'link' => $link]);
    }

    public function url(): string
    {
        return $this->now?->link ?: route('bxregions.paper', $this);
    }

    /** @param  array<int, int>  $products */
    public function asks(array $products, bool $business): bool
    {
        return $this->now && ! ($this->consumers && $business) && (! $this->products || array_intersect(array_map(intval(...), $this->products), $products));
    }
}
