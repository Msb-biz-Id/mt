<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BudgetItem;
use App\Models\HppItem;
use App\Models\Project;
use App\Models\RabCategory;
use App\Models\RabItem;
use App\Models\RabVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RabController extends Controller
{
    public function create(Project $project): Response
    {
        return Inertia::render('Rab/Form', [
            'project' => $project->load('outlet:id,name,code'),
            'categories' => $project->rabVersions()->with('categories.items')->orderByDesc('version')->first()?->categories ?? [],
        ]);
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('rab.manage') || $request->user()->can('rab.approve'), 403);
        $data = $request->validate([
            'categories' => ['required', 'array', 'min:1'],
            'categories.*.code' => ['required', 'string', 'max:4'],
            'categories.*.name' => ['required', 'string', 'max:255'],
            'categories.*.items' => ['required', 'array', 'min:1'],
            'categories.*.items.*.name' => ['required', 'string', 'max:255'],
            'categories.*.items.*.spec' => ['nullable', 'string', 'max:255'],
            'categories.*.items.*.volume' => ['required', 'numeric', 'min:0'],
            'categories.*.items.*.unit' => ['nullable', 'string', 'max:24'],
            'categories.*.items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'categories.*.items.*.vendor_id' => ['nullable', 'exists:vendors,id'],
        ]);

        $versionNumber = (int) $project->rabVersions()->max('version') + 1;
        $total = 0.0;
        foreach ($data['categories'] as $cat) {
            foreach ($cat['items'] as $item) {
                $total += (float) $item['volume'] * (float) $item['unit_price'];
            }
        }

        $version = RabVersion::create([
            'project_id' => $project->id,
            'kind' => $project->isPengadaan() ? 'hpp' : 'rab',
            'version' => $versionNumber,
            'is_approved' => false,
            'total_value' => $total,
            'fee_percent' => $project->fee_percent,
        ]);

        foreach ($data['categories'] as $ci => $cat) {
            $category = RabCategory::create([
                'rab_version_id' => $version->id,
                'code' => $cat['code'],
                'name' => $cat['name'],
                'sort' => $ci,
            ]);
            foreach ($cat['items'] as $ii => $item) {
                $totalPrice = (float) $item['volume'] * (float) $item['unit_price'];
                RabItem::create([
                    'rab_category_id' => $category->id,
                    'no' => ($ii + 1).'.0',
                    'name' => $item['name'],
                    'spec' => $item['spec'] ?? null,
                    'volume' => $item['volume'],
                    'unit' => $item['unit'] ?? null,
                    'unit_price' => $item['unit_price'],
                    'total_price' => $totalPrice,
                    'weight_percent' => $total > 0 ? round($totalPrice / $total * 100, 4) : 0,
                    'vendor_id' => $item['vendor_id'] ?? null,
                    'sort' => $ii,
                ]);
            }
        }

        $project->update(['rab_total' => $total]);

        return redirect()->route('projects.show', $project)->with('success', 'RAB versi '.$versionNumber.' disimpan.');
    }

    public function approve(Request $request, RabVersion $version): RedirectResponse
    {
        abort_unless($request->user()->can('rab.approve'), 403);
        $version->load('project');

        if (! $version->project->isBaru() && ! $version->project->isRenovasi()) {
            return back()->with('error', 'RAB hanya untuk proyek Baru/Renovasi.');
        }

        RabVersion::query()->where('project_id', $version->project_id)->update(['is_approved' => false]);
        $version->update(['is_approved' => true, 'approved_by' => $request->user()->id]);
        $version->project->update(['rab_total' => $version->total_value]);

        BudgetItem::query()->where('project_id', $version->project_id)->delete();
        $version->load('categories.items');
        $sort = 0;
        foreach ($version->categories as $cat) {
            foreach ($cat->items as $item) {
                BudgetItem::create([
                    'project_id' => $version->project_id,
                    'rab_item_id' => $item->id,
                    'code' => $cat->code.'.'.$item->no,
                    'name' => $item->name,
                    'category_group' => 'langsung',
                    'sub_group' => match ($cat->code) {
                        'C' => 'subkon',
                        'A' => 'subkon',
                        default => 'bahan',
                    },
                    'budget_amount' => $item->total_price,
                    'sort' => ++$sort,
                ]);
            }
        }

        return back()->with('success', 'RAB berhasil di-approve.');
    }

    public function storeHpp(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('rab.manage') || $request->user()->can('rab.approve'), 403);
        abort_unless($project->isPengadaan(), 422, 'HPP hanya untuk proyek Pengadaan.');

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'numeric', 'min:0'],
            'items.*.unit' => ['nullable', 'string', 'max:24'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.vendor_id' => ['nullable', 'exists:vendors,id'],
        ]);

        $total = 0.0;
        foreach ($data['items'] as $i => $item) {
            $cost = (float) $item['qty'] * (float) $item['unit_cost'];
            $total += $cost;
            HppItem::create([
                'project_id' => $project->id,
                'no' => ($i + 1).'.0',
                'name' => $item['name'],
                'qty' => $item['qty'],
                'unit' => $item['unit'] ?? null,
                'unit_cost' => $item['unit_cost'],
                'total_cost' => $cost,
                'vendor_id' => $item['vendor_id'] ?? null,
                'sort' => $i,
            ]);
        }
        $project->update(['hpp_total' => $total]);

        BudgetItem::query()->where('project_id', $project->id)->delete();
        foreach ($project->hppItems()->get() as $i => $item) {
            BudgetItem::create([
                'project_id' => $project->id,
                'hpp_item_id' => $item->id,
                'code' => 'HPP.'.($i + 1),
                'name' => $item->name,
                'category_group' => 'langsung',
                'sub_group' => 'bahan',
                'budget_amount' => $item->total_cost,
                'sort' => $i,
            ]);
        }

        return back()->with('success', 'HPP disimpan.');
    }
}
