<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Models;

use Illuminate\Database\Eloquent\Model;

/** Prices in one money that follow those in another. */
class Follow extends Model
{
    protected $table = 'ext_bloxent_regions_follows';

    protected $guarded = [];

    protected $casts = ['is_on' => 'boolean', 'extra' => 'float', 'step' => 'float', 'own' => 'float', 'rate' => 'float', 'looked_at' => 'datetime', 'moved_at' => 'datetime'];
}
