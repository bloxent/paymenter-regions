<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Somebody agreed to something. Written once. */
class Yes extends Model
{
    protected $table = 'ext_bloxent_regions_yes';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['at' => 'datetime'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function proof(): BelongsTo
    {
        return $this->belongsTo(Proof::class, 'order_id', 'order_id');
    }
}
