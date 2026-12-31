<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What a paper said at one time. Never changed. */
class Version extends Model
{
    protected $table = 'ext_bloxent_regions_versions';

    protected $guarded = [];

    public function paper(): BelongsTo
    {
        return $this->belongsTo(Paper::class);
    }
}
