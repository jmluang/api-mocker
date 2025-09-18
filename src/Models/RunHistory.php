<?php

declare(strict_types=1);

namespace ApiMocker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RunHistory extends Model
{
    protected $table = 'apimocker_run_histories';

    protected $fillable = [
        'scenario_id',
        'run_uuid',
        'status',
        'meta',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(Scenario::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RunLog::class, 'run_history_id');
    }
}
