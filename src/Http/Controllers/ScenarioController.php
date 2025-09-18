<?php

declare(strict_types=1);

namespace ApiMocker\Http\Controllers;

use ApiMocker\Services\Scenarios\ScenarioExecutor;
use ApiMocker\Services\Scenarios\ScenarioRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScenarioController extends Controller
{
    public function __construct(
        private readonly ScenarioRepository $scenarios,
        private readonly ScenarioExecutor $executor,
    ) {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Scenarios/Index', [
            'scenarios' => $this->scenarios->list(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        $scenarioId = $this->scenarios->create($attributes);

        return redirect()->route('apimocker.scenarios.show', $scenarioId);
    }

    public function show(string $scenario): Response
    {
        $scenarioData = $this->scenarios->find($scenario);

        return Inertia::render('Scenarios/Show', [
            'scenario' => $scenarioData,
            'steps' => $scenarioData['steps'] ?? [],
        ]);
    }

    public function update(Request $request, string $scenario): RedirectResponse
    {
        // TODO: implement update logic once persistence layer is ready.
        return redirect()->route('apimocker.scenarios.show', $scenario);
    }

    public function run(string $scenario): RedirectResponse
    {
        $result = $this->executor->execute($scenario, [
            'trigger' => 'manual',
        ]);

        return redirect()->route('apimocker.runs.show', $result['run_id']);
    }
}
