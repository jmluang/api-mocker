<?php

declare(strict_types=1);

namespace ApiMocker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScenarioStep extends Model
{
    protected $table = 'apimocker_scenario_steps';

    protected $fillable = [
        'scenario_id',
        'sort_order',
        'name',
        'http_method',
        'http_uri',
        'request_headers',
        'request_payload',
        'assertions',
        'extractions',
        'is_optional',
    ];

    protected $casts = [
        'request_headers' => 'array',
        'request_payload' => 'array',
        'assertions' => 'array',
        'extractions' => 'array',
        'is_optional' => 'bool',
    ];

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(Scenario::class);
    }
}
