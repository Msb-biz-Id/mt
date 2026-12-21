<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Timeline;
use App\Models\TimelineItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TimelineController extends Controller
{
    public function show(Request $request, Project $project): Response
    {
        abort_unless($request->user()->can('project.view'), 403);
        abort_unless($project->isBaru() || $project->isRenovasi(), 404);

        $timeline = $project->timelines()->with('items')->latest()->first();

        return Inertia::render('Timelines/Show', [
            'project' => $project->load('outlet:id,name,code'),
            'timeline' => $timeline,
            'canManage' => $request->user()->can('progress.manage'),
        ]);
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('progress.manage'), 403);
        abort_unless($project->isBaru() || $project->isRenovasi(), 422);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.start_date' => ['required', 'date'],
            'items.*.end_date' => ['required', 'date', 'after_or_equal:items.*.start_date'],
            'items.*.weight_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $timeline = Timeline::create([
            'project_id' => $project->id,
            'name' => $data['name'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => 'aktif',
            'created_by' => $request->user()->id,
        ]);

        foreach ($data['items'] as $i => $item) {
            TimelineItem::create([
                'timeline_id' => $timeline->id,
                'name' => $item['name'],
                'start_date' => $item['start_date'],
                'end_date' => $item['end_date'],
                'weight_percent' => $item['weight_percent'] ?? 0,
                'progress_percent' => 0,
                'sort' => $i,
            ]);
        }

        return back()->with('success', 'Timeline disimpan.');
    }
}
