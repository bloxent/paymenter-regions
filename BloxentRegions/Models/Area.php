<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Models;

use App\Models\TaxRate;
use Illuminate\Database\Eloquent\Model;
use Paymenter\Extensions\Others\BloxentRegions\Regions;

/** A state or province with taxes of its own. Without a code it is the whole country, with a tax out of several parts. */
class Area extends Model
{
    protected $table = 'ext_bloxent_regions_areas';

    protected $guarded = [];

    protected $casts = ['parts' => 'array', 'goal' => 'float'];

    protected $attributes = ['code' => ''];

    protected static function booted(): void
    {
        static::saving(function (self $one): void {
            $one->code = strtoupper(trim((string) $one->code));
        });
        // Paymenter looks for the country first. Without one it would never ask for the state.
        static::saved(function (self $one): void {
            if (! TaxRate::withoutGlobalScopes()->where('country', $one->country)->exists()) {
                TaxRate::create(['name' => 'Tax', 'rate' => 0, 'country' => $one->country]);
            }
            Regions::changed();
        });
        static::deleted(fn () => Regions::changed());
    }
}
