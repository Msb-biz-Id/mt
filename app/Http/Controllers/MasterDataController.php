<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Client;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Master/Index', [
            'clients' => Client::query()->withCount('projects')->orderBy('name')->get(),
            'vendors' => Vendor::query()->withCount('contracts')->orderBy('name')->get(),
            'categories' => Category::query()->orderBy('type')->orderBy('name')->get(),
            'canManage' => $request->user()->can('master.manage'),
        ]);
    }

    public function storeClient(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        Client::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'purchase_request_no' => ['nullable', 'string', 'max:255'],
        ]));

        return back()->with('success', 'Klien ditambahkan.');
    }

    public function storeVendor(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        Vendor::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['subkontraktor', 'supplier', 'fabricator', 'hpl', 'banner', 'tenaga'])],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:32'],
            'category' => ['nullable', 'string', 'max:255'],
        ]) + ['is_active' => true]);

        return back()->with('success', 'Vendor ditambahkan.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        Category::create($request->validate([
            'code' => ['required', 'string', 'max:16'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['masuk', 'keluar'])],
            'cost_group' => ['nullable', Rule::in(['bahan', 'upah', 'alat', 'subkon', 'overhead'])],
        ]) + ['is_active' => true]);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function updateClient(Request $request, Client $client): RedirectResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $client->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'purchase_request_no' => ['nullable', 'string', 'max:255'],
        ]));

        return back()->with('success', 'Klien diperbarui.');
    }

    public function updateVendor(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $vendor->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['subkontraktor', 'supplier', 'fabricator', 'hpl', 'banner', 'tenaga'])],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:32'],
            'category' => ['nullable', 'string', 'max:255'],
        ]));

        return back()->with('success', 'Vendor diperbarui.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $category->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'cost_group' => ['nullable', Rule::in(['bahan', 'upah', 'alat', 'subkon', 'overhead'])],
            'is_active' => ['boolean'],
        ]));

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroyClient(Request $request, Client $client): RedirectResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        abort_if($client->projects()->exists(), 422, 'Klien masih memiliki proyek.');
        $client->delete();

        return back()->with('success', 'Klien dihapus.');
    }

    public function destroyVendor(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        abort_if($vendor->contracts()->exists(), 422, 'Vendor masih memiliki kontrak.');
        $vendor->delete();

        return back()->with('success', 'Vendor dihapus.');
    }
}
