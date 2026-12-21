<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Checklist;
use App\Models\Project;
use App\Models\ProjectIssue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChecklistController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('checklist.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'inspection_date' => ['nullable', 'date'],
            'inspector_name' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.section' => ['required', 'string', 'max:64'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.result' => ['nullable', 'in:sesuai,perbaikan'],
            'items.*.note' => ['nullable', 'string'],
        ]);

        $checklist = Checklist::create([
            'project_id' => $project->id,
            'title' => $data['title'],
            'inspection_date' => $data['inspection_date'] ?? now()->toDateString(),
            'inspector_name' => $data['inspector_name'] ?? $request->user()->name,
            'status' => 'selesai',
        ]);

        foreach ($data['items'] as $i => $item) {
            $checklist->items()->create([
                'section' => $item['section'],
                'no' => ($i + 1).'.0',
                'name' => $item['name'],
                'result' => $item['result'] ?? null,
                'note' => $item['note'] ?? null,
                'sort' => $i,
            ]);
        }

        return back()->with('success', 'Checklist disimpan.');
    }

    public function issues(Request $request, Project $project): Response
    {
        return Inertia::render('Projects/Issues', [
            'project' => $project,
            'issues' => $project->issues()->latest()->get(),
            'canManage' => $request->user()->can('checklist.manage'),
        ]);
    }

    public function storeIssue(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('checklist.manage'), 403);
        ProjectIssue::create($request->validate([
            'aspect' => ['required', 'string', 'max:255'],
            'issue' => ['required', 'string'],
            'action' => ['nullable', 'string'],
            'pic' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:open,in_progress,resolved'],
            'due_date' => ['nullable', 'date'],
        ]) + ['project_id' => $project->id]);

        return back()->with('success', 'Kendala dicatat.');
    }
}
