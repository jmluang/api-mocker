<?php

declare(strict_types=1);

namespace ApiMocker\Http\Controllers;

use ApiMocker\Services\Runs\RunRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RunController extends Controller
{
    public function __construct(
        private readonly RunRepository $runs,
    ) {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Runs/Index', [
            'runs' => $this->runs->list(),
        ]);
    }

    public function show(string $run): Response
    {
        return Inertia::render('Runs/Show', [
            'run' => $this->runs->find($run),
        ]);
    }
}
