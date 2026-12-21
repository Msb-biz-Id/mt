<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\DocumentTemplate;
use App\Models\Project;
use App\Models\Spk;
use App\Models\Vendor;
use App\Services\DocumentNumberService;
use App\Services\DocumentTemplateService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SpkController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('spk.view'), 403);

        return Inertia::render('Spk/Index', [
            'spks' => Spk::query()->whereIn('project_id', Project::query()->forUser($request->user())->pluck('id'))->with(['project:id,code,title,outlet_id,procurement_type', 'vendor:id,name', 'template:id,name'])->latest()->paginate(15),
            'canIssue' => $request->user()->can('spk.issue'),
            'canSign' => $request->user()->can('spk.sign'),
        ]);
    }

    public function create(Request $request, Project $project): Response
    {
        abort_unless($request->user()->can('spk.view'), 403);
        abort_unless($project->isBaru(), 403, 'SPK/BAST hanya untuk proyek Baru.');

        return Inertia::render('Spk/Create', [
            'project' => $project->load(['outlet:id,name,code,address,city', 'client:id,name,pic_name']),
            'templates' => DocumentTemplate::query()->where('kind', 'spk')->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'is_default']),
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'pic_name']),
            'contracts' => $project->contracts()->with('vendor:id,name')->get(['id', 'project_id', 'vendor_id', 'title', 'total_value']),
        ]);
    }

    public function store(Request $request, Project $project, DocumentNumberService $numbers, DocumentTemplateService $renderer): RedirectResponse
    {
        abort_unless($request->user()->can('spk.issue'), 403);
        abort_unless($project->isBaru(), 422, 'SPK hanya untuk proyek Baru.');

        $data = $request->validate([
            'template_id' => ['required', 'exists:document_templates,id'],
            'vendor_id' => ['required', 'exists:vendors,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'title' => ['required', 'string', 'max:255'],
            'scope_of_work' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $template = DocumentTemplate::findOrFail($data['template_id']);
        $vendor = Vendor::findOrFail($data['vendor_id']);
        $contract = ! empty($data['contract_id']) ? Contract::with('terms')->find($data['contract_id']) : null;
        $number = $numbers->spk($project);

        $spk = new Spk([
            'number' => $number,
            'project_id' => $project->id,
            'contract_id' => $contract?->id,
            'vendor_id' => $vendor->id,
            'template_id' => $template->id,
            'title' => $data['title'],
            'scope_of_work' => $data['scope_of_work'] ?? null,
            'total_value' => (float) ($contract?->total_value ?? $project->rab_total),
            'start_date' => $data['start_date'] ?? $project->start_date,
            'end_date' => $data['end_date'] ?? $project->end_date,
            'term_summary' => $contract ? $contract->terms->map->only(['sequence', 'name', 'percent', 'amount'])->all() : null,
            'status' => 'terbit',
            'issued_by' => $request->user()->id,
            'issued_at' => now(),
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);
        $spk->save();

        $variables = $renderer->buildVariables($project, $vendor, $contract, $spk);
        $spk->update(['content_snapshot' => $variables]);

        return redirect()->route('spks.show', $spk)->with('success', 'SPK diterbitkan.');
    }

    public function show(Request $request, Spk $spk, DocumentTemplateService $renderer): Response
    {
        abort_unless($request->user()->can('spk.view'), 403);
        $spk->load(['project.outlet', 'project.client', 'vendor', 'contract.terms', 'template']);
        if ($request->user()->hasRole('customer') && $spk->project->client_id !== $request->user()->client_id) {
            abort(403);
        }

        return Inertia::render('Spk/Show', [
            'spk' => $spk,
            'html' => $spk->template ? $renderer->render($spk->template, $spk->content_snapshot ?? $renderer->buildVariables($spk->project, $spk->vendor, $spk->contract, $spk)) : '',
            'canSign' => $request->user()->can('spk.sign'),
        ]);
    }

    public function sign(Request $request, Spk $spk): RedirectResponse
    {
        abort_unless($request->user()->can('spk.sign'), 403);
        $request->validate(['party' => ['required', 'in:vendor,msc']]);

        if ($request->input('party') === 'msc') {
            $spk->update(['signed_msc_at' => now(), 'status' => 'ditandatangani']);
        } else {
            $spk->update(['signed_vendor_at' => now(), 'status' => $spk->signed_msc_at ? 'ditandatangani' : 'ditandatangani']);
        }

        return back()->with('success', 'Tanda tangan dicatat.');
    }

    public function complete(Request $request, Spk $spk): RedirectResponse
    {
        abort_unless($request->user()->can('spk.issue') || $request->user()->can('spk.sign'), 403);
        $spk->update(['status' => 'selesai']);

        return back()->with('success', 'SPK selesai.');
    }

    public function pdf(Request $request, Spk $spk): \Illuminate\Http\Response
    {
        abort_unless($request->user()->can('spk.view'), 403);
        $spk->load(['project.outlet', 'project.client', 'vendor', 'contract.terms', 'template']);
        if ($request->user()->hasRole('customer') && $spk->project->client_id !== $request->user()->client_id) {
            abort(403);
        }
        $html = $spk->template ? app(DocumentTemplateService::class)->render($spk->template, $spk->content_snapshot ?? []) : '';
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml('<html><body style="font-family:DejaVu Sans,sans-serif;font-size:12px">'.$html.'</body></html>', 'UTF-8');
        $dompdf->setPaper($spk->template?->paper ?? 'A4', $spk->template?->orientation ?? 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$spk->number.'.pdf"',
        ]);
    }
}
