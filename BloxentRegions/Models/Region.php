<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Models;

use Illuminate\Database\Eloquent\Model;

/** Some countries, and what is different there. */
class Region extends Model
{
    /** For every country no other region has. */
    public const string REST = '*';

    protected $table = 'ext_bloxent_regions_regions';

    protected $guarded = [];

    protected $casts = ['countries' => 'array', 'without' => 'array', 'closed' => 'boolean'];
}
