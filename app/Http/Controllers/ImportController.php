<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Project;
use App\Models\RabCategory;
use App\Models\RabItem;
use App\Models\RabVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ImportController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('project.manage'), 403);

        return Inertia::render('Imports/Index', [
            'outlets' => Outlet::query()->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    /**
     * Import RAB dari CSV: kategori;item;volume;satuan;harga_satuan
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('project.manage'), 403);
        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'csv' => ['required', 'string'],
        ]);

        $project = Project::findOrFail($data['project_id']);
        $version = RabVersion::create([
            'project_id' => $project->id,
            'kind' => $project->isPengadaan() ? 'hpp' : 'rab',
            'version' => (int) $project->rabVersions()->max('version') + 1,
            'total_value' => 0,
            'is_approved' => false,
            'notes' => 'Import CSV',
        ]);

        $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['csv'])));
        $cats = [];
        $total = 0.0;
        foreach ($lines as $index => $line) {
            $cols = str_getcsv($line, ';');
            if ($index === 0 && strtolower($cols[0]) === 'kategori') {
                continue;
            }
            if (count($cols) < 5) {
                continue;
            }
            [$catName, $itemName, $volume, $unit, $price] = array_map('trim', array_slice($cols, 0, 5));
            $code = strtoupper(substr($catName, 0, 4));
            $cats[$code] ??= RabCategory::create(['rab_version_id' => $version->id, 'code' => $code, 'name' => $catName, 'sort' => count($cats)]);
            $totalPrice = (float) $volume * (float) $price;
            $total += $totalPrice;
            RabItem::create([
                'rab_category_id' => $cats[$code]->id,
                'no' => (RabItem::where('rab_category_id', $cats[$code]->id)->count() + 1).'.0',
                'name' => $itemName,
                'volume' => (float) $volume,
                'unit' => $unit,
                'unit_price' => (float) $price,
                'total_price' => $totalPrice,
                'sort' => RabItem::where('rab_category_id', $cats[$code]->id)->count(),
            ]);
        }

        $version->update(['total_value' => $total]);
        if ($project->isPengadaan()) {
            $project->update(['hpp_total' => $total]);
        } else {
            $project->update(['rab_total' => $total]);
        }

        return redirect()->route('projects.show', $project)->with('success', 'Import selesai: '.count($lines).' baris diproses.');
    }
}
