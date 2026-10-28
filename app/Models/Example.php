<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Example extends Model
{
    protected $fillable = ['label', 'text'];

    /** @return HasMany<ClassifyJob, $this> */
    public function classifyJobs(): HasMany
    {
        return $this->hasMany(ClassifyJob::class, 'nearest_example_id');
    }
}
