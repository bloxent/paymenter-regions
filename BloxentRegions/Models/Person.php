<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Paymenter\Extensions\Others\BloxentRegions\Regions;

/** The state somebody lives in, and whether the team lets them buy without tax. */
class Person extends Model
{
    protected $table = 'ext_bloxent_regions_people';

    protected $guarded = [];

    protected $casts = ['without' => 'boolean', 'until' => 'date'];

    protected static function booted(): void
    {
        static::saved(fn () => Regions::changed());
        static::deleted(fn () => Regions::changed());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** The day itself still counts. */
    public function scopeFree(Builder $query): void
    {
        $query->where('without', true)->where(fn ($query) => $query->whereNull('until')->orWhere('until', '>=', today()));
    }
}
