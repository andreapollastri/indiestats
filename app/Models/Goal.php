<?php

namespace App\Models;

use App\Audit\Audited;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Goal extends Model
{
    use Audited;
    use HasFactory;

    protected $fillable = [
        'site_id',
        'label',
        'event_name',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
