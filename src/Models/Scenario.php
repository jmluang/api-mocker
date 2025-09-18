<?php

declare(strict_types=1);

namespace ApiMocker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Scenario extends Model
{
    protected $table = 'apimocker_scenarios';

    protected $fillable = [
        'name',
        'description',
        'tags',
        'is_active',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_active' => 'bool',
    ];

    public function steps(): HasMany
    {
        return $this->hasMany(ScenarioStep::class)->orderBy('sort_order');
    }

    public function variables(): HasMany
    {
        return $this->hasMany(SceneVariable::class);
    }
}
