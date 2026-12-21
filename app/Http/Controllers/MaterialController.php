<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Material;
use App\Models\MaterialTransaction;
use App\Models\Project;
use App\Models\Vendor;
use App\Services\AutoPostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MaterialController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('project.view') && ! $request->user()->hasRole('customer'), 403);

        $projectIds = Project::query()->forUser($request->user())->pluck('id');
        $materials = Material::query()->with('category:id,name')->where('is_active', true)->orderBy('name')->get();
        $stocks = MaterialTransaction::query()->whereIn('project_id', $projectIds)
            ->selectRaw("material_id, project_id,
                SUM(CASE WHEN type = 'purchase' THEN qty ELSE 0 END) as purchased,
                SUM(CASE WHEN type = 'usage' THEN qty ELSE 0 END) as used,
                SUM(CASE WHEN type = 'return' THEN qty ELSE 0 END) as returned")
            ->groupBy('material_id', 'project_id')
            ->get();
        $requests = MaterialTransaction::query()->whereIn('project_id', $projectIds)->where('type', 'request')->with(['material:id,name,unit', 'project:id,code,title', 'requester:id,name', 'approver:id,name'])->latest()->limit(30)->get();

        return Inertia::render('Materials/Index', [
            'materials' => $materials,
            'stocks' => $stocks,
            'pendingRequests' => $requests->where('status', 'pending')->values(),
            'requests' => $requests,
            'projects' => Project::query()->forUser($request->user())->orderBy('title')->get(['id', 'code', 'title']),
            'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name']),
            'canManageMaterial' => $request->user()->can('rab.manage'),
            'canApprove' => $request->user()->can('rab.manage') || $request->user()->can('finance.manage'),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()->can('rab.manage'), 403);

        return Inertia::render('Materials/Create', [
            'categories' => Category::query()->where('type', 'keluar')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('rab.manage'), 403);
        Material::create($request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:materials,code'],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:24'],
            'category_id' => ['nullable', 'exists:categories,id'],
        ]) + ['is_active' => true]);

        return back()->with('success', 'Material ditambahkan.');
    }

    public function store(Request $request, AutoPostingService $posting): RedirectResponse
    {
        abort_unless($request->user()->can('rab.manage') || $request->user()->can('progress.manage'), 403);
        $data = $request->validate([
            'material_id' => ['required', 'exists:materials,id'],
            'project_id' => ['required', 'exists:projects,id'],
            'date' => ['required', 'date'],
            'type' => ['required', Rule::in(['request', 'purchase', 'usage', 'return', 'transfer'])],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $mt = MaterialTransaction::create($data + [
            'amount' => isset($data['unit_cost']) ? (float) $data['unit_cost'] * (float) $data['qty'] : null,
            'status' => $data['type'] === 'request' ? 'pending' : null,
            'requested_by' => $request->user()->id,
        ]);

        if ($data['type'] === 'purchase' && $data['unit_cost'] ?? null) {
            $posting->postMaterialPurchase($mt);
        }

        return back()->with('success', 'Transaksi material dicatat.');
    }

    public function approve(Request $request, MaterialTransaction $materialTransaction): RedirectResponse
    {
        abort_unless($request->user()->can('rab.manage') || $request->user()->can('finance.manage'), 403);
        $materialTransaction->update(['status' => 'approved', 'approved_by' => $request->user()->id]);

        return back()->with('success', 'Request material disetujui.');
    }

    public function reject(Request $request, MaterialTransaction $materialTransaction): RedirectResponse
    {
        abort_unless($request->user()->can('rab.manage') || $request->user()->can('finance.manage'), 403);
        $materialTransaction->update(['status' => 'rejected', 'approved_by' => $request->user()->id]);

        return back()->with('success', 'Request material ditolak.');
    }
}
