<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A company with a VAT number of the EU. */
class Business extends Model
{
    protected $table = 'ext_bloxent_regions_businesses';

    protected $guarded = [];

    protected $casts = ['good_at' => 'datetime', 'asked_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
