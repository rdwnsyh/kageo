<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * Activity log dengan UUID sebagai route key, agar URL detail log
 * di panel admin tidak membuka ID auto-increment.
 */
class Activity extends SpatieActivity
{
    use HasPublicUuid;
}
