<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassifyJob extends Model
{
    protected $fillable = ['text', 'predicted', 'method', 'score', 'nearest_example_id'];

    /** @return BelongsTo<Example, $this> */
    public function nearestExample(): BelongsTo
    {
        return $this->belongsTo(Example::class, 'nearest_example_id');
    }
}
