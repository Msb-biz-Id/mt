<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OutletController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Outlet::query()->forUser($request->user())
            ->with(['client:id,name'])
            ->withCount([
                'projects as baru_count' => fn ($q) => $q->where('procurement_type', 'baru'),
                'projects as renovasi_count' => fn ($q) => $q->where('procurement_type', 'renovasi'),
                'projects as pengadaan_count' => fn ($q) => $q->where('procurement_type', 'pengadaan'),
            ])
            ->withSum('projects as total_nilai', 'rab_total');

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%");
            });
        }
        if ($city = $request->string('city')->toString()) {
            $query->where('city', $city);
        }
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $sort = $request->string('sort', 'name')->toString();
        $dir = $request->string('dir', 'asc')->toString() === 'desc' ? 'desc' : 'asc';
        $allowed = ['name', 'code', 'renovasi_count', 'pengadaan_count', 'baru_count', 'city'];
        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'name', $dir);

        return Inertia::render('Outlets/Index', [
            'outlets' => $query->paginate(12)->withQueryString(),
            'filters' => $request->only(['search', 'city', 'status', 'sort', 'dir']),
            'cities' => Outlet::query()->whereNotNull('city')->distinct()->pluck('city'),
            'canManage' => $request->user()->can('outlet.manage'),
        ]);
    }

    public function show(Request $request, Outlet $outlet): Response
    {
        $outlet->load('client:id,name');
        abort_if($request->user()->hasRole('customer') && $outlet->client_id !== $request->user()->client_id, 403);

        $projects = $outlet->projects()
            ->forUser($request->user())
            ->with('client:id,name')
            ->withCount(['invoices', 'spks', 'basts'])
            ->latest()->get();

        $counts = [
            'baru' => $projects->where('procurement_type', 'baru')->count(),
            'renovasi' => $projects->where('procurement_type', 'renovasi')->count(),
            'pengadaan' => $projects->where('procurement_type', 'pengadaan')->count(),
        ];
        $totalNilai = (float) $projects->sum(fn ($p) => (float) ($p->rab_total > 0 ? $p->rab_total : $p->hpp_total));

        return Inertia::render('Outlets/Show', [
            'outlet' => $outlet,
            'projects' => $projects,
            'counts' => $counts,
            'totalNilai' => $totalNilai,
            'canManage' => $request->user()->can('outlet.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $request->user()->can('outlet.manage') || abort(403);

        Outlet::create($data + ['created_by' => $request->user()->id]);
        app(ActivityLogger::class)->log('outlet.create', 'Outlet dibuat: '.$data['name'], null, $data, $request);

        return back()->with('success', 'Outlet berhasil dibuat.');
    }

    public function update(Request $request, Outlet $outlet): RedirectResponse
    {
        $request->user()->can('outlet.manage') || abort(403);
        $outlet->update($this->validated($request, $outlet));
        app(ActivityLogger::class)->log('outlet.update', 'Outlet diperbarui: '.$outlet->name, $outlet, [], $request);

        return back()->with('success', 'Outlet berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Outlet $outlet = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:32', Rule::unique('outlets', 'code')->ignore($outlet?->id)],
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'manager_name' => ['nullable', 'string', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'outlet_type' => ['required', Rule::in(['pusat', 'cabang', 'mitra'])],
            'status' => ['required', Rule::in(['aktif', 'renovasi', 'tutup'])],
            'opened_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'client_id' => ['nullable', 'exists:clients,id'],
        ]);
    }
}
