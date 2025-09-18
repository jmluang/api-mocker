<?php

declare(strict_types=1);

namespace ApiMocker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SceneVariable extends Model
{
    protected $table = 'apimocker_scene_variables';

    protected $fillable = [
        'scenario_id',
        'step_key',
        'variable_key',
        'expression',
    ];

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(Scenario::class);
    }
}
