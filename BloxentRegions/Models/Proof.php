<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Models;

use Illuminate\Database\Eloquent\Model;

/** Where a buyer was, as they said and as it was seen. */
class Proof extends Model
{
    protected $table = 'ext_bloxent_regions_proofs';

    protected $guarded = [];
}
