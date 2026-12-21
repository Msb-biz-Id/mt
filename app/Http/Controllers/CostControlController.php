<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\VendorBill;
use App\Services\CostControlService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CostControlController extends Controller
{
    public function show(Request $request, Project $project, CostControlService $cost): Response
    {
        abort_unless($request->user()->can('finance.view_margin'), 403);

        return Inertia::render('CostControl/Show', [
            'project' => $project->load(['outlet:id,name,code', 'client:id,name']),
            'summary' => $cost->summary($project),
            'direct' => $cost->directCost($project),
            'bridge' => $cost->cashBridge($project),
            'bills' => VendorBill::query()->where('project_id', $project->id)->with('vendor:id,name')->latest('due_date')->get(),
        ]);
    }

    public function index(Request $request, CostControlService $cost): Response
    {
        abort_unless($request->user()->can('finance.view_margin'), 403);

        return Inertia::render('CostControl/Index', [
            'summary' => $cost->globalSummary(),
            'projects' => Project::query()->with('outlet:id,name,code')->orderBy('title')->get(['id', 'code', 'title', 'outlet_id', 'procurement_type']),
        ]);
    }
}
