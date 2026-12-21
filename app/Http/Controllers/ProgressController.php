<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ProgressEntry;
use App\Models\Project;
use App\Models\RabItem;
use App\Models\TimelineItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('progress.manage'), 403);
        abort_unless($project->isBaru() || $project->isRenovasi(), 422, 'Progres hanya untuk Baru/Renovasi.');

        $data = $request->validate([
            'rab_item_id' => ['required', 'exists:rab_items,id'],
            'percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
            'timeline_item_id' => ['nullable', 'exists:timeline_items,id'],
        ]);

        $item = RabItem::query()->whereHas('category.version', fn ($q) => $q->where('project_id', $project->id))->findOrFail($data['rab_item_id']);

        ProgressEntry::create([
            'rab_item_id' => $item->id,
            'percent' => $data['percent'],
            'note' => $data['note'] ?? null,
            'reported_by' => $request->user()->id,
            'reported_at' => now(),
        ]);

        if (! empty($data['timeline_item_id'])) {
            TimelineItem::where('id', $data['timeline_item_id'])->update(['progress_percent' => $data['percent']]);
        }

        return back()->with('success', 'Progres disimpan.');
    }
}
