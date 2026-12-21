<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Outlet;
use App\Models\ProgressEntry;
use App\Models\Project;
use App\Services\ProjectCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Project::query()->forUser($request->user())
            ->with(['outlet:id,name,code', 'client:id,name'])
            ->withCount(['rabVersions', 'invoices', 'spks', 'basts', 'vendorBills']);

        if ($type = $request->string('type')->toString()) {
            $query->where('procurement_type', $type);
        }
        if ($outletId = $request->integer('outlet_id')) {
            $query->where('outlet_id', $outletId);
        }
        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Projects/Index', [
            'projects' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => $request->only(['type', 'outlet_id', 'search']),
            'outlets' => Outlet::query()->forUser($request->user())->orderBy('name')->get(['id', 'name', 'code']),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'canManage' => $request->user()->can('project.manage'),
        ]);
    }

    public function show(Request $request, Project $project): Response
    {
        $user = $request->user();
        $project->load([
            'outlet:id,name,code,address,city,province',
            'client:id,name,pic_name',
            'rabVersions' => fn ($q) => $q->with(['categories.items.latestProgress', 'approver:id,name'])->orderByDesc('version'),
            'hppItems.vendor:id,name',
            'contracts.vendor:id,name',
            'contracts.terms',
            'invoices' => fn ($q) => $q->with('client:id,name')->latest(),
            'spks.vendor:id,name',
            'basts.vendor:id,name',
            'timelines.items',
            'checklists.items',
            'issues',
            'vendorBills.vendor:id,name',
        ]);

        abort_if($user->hasRole('customer') && $project->client_id !== $user->client_id, 403);

        $approvedRab = $project->rabVersions->firstWhere('is_approved', true) ?? $project->rabVersions->first();
        $customer_only_approved = $user->hasRole('customer');
        if ($customer_only_approved) {
            $project->setRelation('rabVersions', $project->rabVersions->where('is_approved', true)->values());
            $project->setRelation('hppItems', collect());
        }

        $progress = null;
        if ($approvedRab && $user->can('rab.view')) {
            $items = $approvedRab->categories->flatMap->items;
            $total = (float) $items->sum('total_price');
            $weighted = $items->sum(function ($item) use ($total) {
                $pct = (float) ($item->latestProgress?->percent ?? 0);
                $weight = (float) $item->weight_percent ?: ($total > 0 ? (float) $item->total_price / $total * 100 : 0);

                return $weight * $pct / 100;
            });
            $progress = round($weighted, 2);
        }

        return Inertia::render('Projects/Show', [
            'project' => $project,
            'progress' => $progress,
            'progressHistory' => ProgressEntry::query()->whereHas('item.category.version', fn ($q) => $q->where('project_id', $project->id))->with(['item:id,name', 'reporter:id,name'])->latest('reported_at')->limit(20)->get(),
            'can' => [
                'manage' => $user->can('project.manage'),
                'rab_manage' => $user->can('rab.manage'),
                'rab_approve' => $user->can('rab.approve'),
                'finance_view' => $user->can('finance.view'),
                'finance_view_margin' => $user->can('finance.view_margin'),
                'invoice_manage' => $user->can('invoice.manage'),
                'progress_manage' => $user->can('progress.manage'),
                'spk_issue' => $user->can('spk.issue'),
                'spk_sign' => $user->can('spk.sign'),
                'cost_view' => $user->can('report.view'),
            ],
        ]);
    }

    public function store(Request $request, ProjectCodeService $codes): RedirectResponse
    {
        abort_unless($request->user()->can('project.manage'), 403);
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'procurement_type' => ['required', Rule::in(['baru', 'renovasi', 'pengadaan'])],
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'agent_name' => ['nullable', 'string', 'max:255'],
            'scope_area' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'margin_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $outlet = Outlet::findOrFail($data['outlet_id']);
        $prefix = $outlet->code.'-'.$data['procurement_type'][0];

        Project::create($data + [
            'code' => $codes->next($prefix),
            'city' => $outlet->city,
            'province' => $outlet->province,
            'location' => $outlet->address,
            'fee_percent' => $data['fee_percent'] ?? 3,
            'margin_percent' => $data['margin_percent'] ?? 3,
            'status' => 'aktif',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Proyek berhasil dibuat.');
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('project.manage'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'agent_name' => ['nullable', 'string', 'max:255'],
            'scope_area' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'margin_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(['draft', 'aktif', 'selesai', 'batal'])],
            'procurement_type' => ['required', Rule::in(['baru', 'renovasi', 'pengadaan'])],
        ]);
        $project->update($data);

        return back()->with('success', 'Proyek diperbarui.');
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('project.manage'), 403);
        $project->delete();

        return redirect()->route('projects.index')->with('success', 'Proyek dihapus.');
    }
}
