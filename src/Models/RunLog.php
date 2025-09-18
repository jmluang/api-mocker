<?php

declare(strict_types=1);

namespace ApiMocker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunLog extends Model
{
    protected $table = 'apimocker_run_logs';

    protected $fillable = [
        'run_history_id',
        'step_number',
        'level',
        'message',
        'context',
    ];

    protected $casts = [
        'context' => 'array',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(RunHistory::class, 'run_history_id');
    }
}
