<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bast;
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

class BastController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('spk.view'), 403);

        return Inertia::render('Bast/Index', [
            'basts' => Bast::query()->whereIn('project_id', Project::query()->forUser($request->user())->pluck('id'))->with(['project:id,code,title', 'vendor:id,name', 'template:id,name'])->latest()->paginate(15),
            'canIssue' => $request->user()->can('spk.issue'),
        ]);
    }

    public function create(Request $request, Project $project): Response
    {
        abort_unless($request->user()->can('spk.view'), 403);
        abort_unless($project->isBaru(), 403, 'SPK/BAST hanya untuk proyek Baru.');

        return Inertia::render('Bast/Create', [
            'project' => $project->load(['outlet:id,name,code,address,city', 'client:id,name,pic_name']),
            'templates' => DocumentTemplate::query()->where('kind', 'bast')->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'is_default']),
            'spks' => $project->spks()->with('vendor:id,name')->get(['id', 'project_id', 'vendor_id', 'number', 'title', 'total_value']),
        ]);
    }

    public function store(Request $request, Project $project, DocumentNumberService $numbers, DocumentTemplateService $renderer): RedirectResponse
    {
        abort_unless($request->user()->can('spk.issue'), 403);
        abort_unless($project->isBaru(), 422, 'BAST hanya untuk proyek Baru.');

        $data = $request->validate([
            'template_id' => ['required', 'exists:document_templates,id'],
            'vendor_id' => ['required', 'exists:vendors,id'],
            'spk_id' => ['nullable', 'exists:spks,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'title' => ['required', 'string', 'max:255'],
            'handover_date' => ['nullable', 'date'],
            'welfare_period_start' => ['nullable', 'date'],
            'welfare_period_end' => ['nullable', 'date', 'after_or_equal:welfare_period_start'],
            'notes' => ['nullable', 'string'],
        ]);

        $template = DocumentTemplate::findOrFail($data['template_id']);
        $vendor = Vendor::findOrFail($data['vendor_id']);
        $spk = ! empty($data['spk_id']) ? Spk::find($data['spk_id']) : null;
        $number = $numbers->bast($project);

        $bast = new Bast([
            'number' => $number,
            'project_id' => $project->id,
            'spk_id' => $spk?->id,
            'contract_id' => $data['contract_id'] ?? $spk?->contract_id,
            'vendor_id' => $vendor->id,
            'template_id' => $template->id,
            'title' => $data['title'],
            'handover_date' => $data['handover_date'] ?? now()->toDateString(),
            'welfare_period_start' => $data['welfare_period_start'] ?? null,
            'welfare_period_end' => $data['welfare_period_end'] ?? null,
            'status' => 'terbit',
            'issued_by' => $request->user()->id,
            'issued_at' => now(),
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);
        $bast->save();

        $variables = $renderer->buildVariables($project, $vendor, $bast->contract ?? null, $spk, $bast);
        $bast->update(['content_snapshot' => $variables]);

        return redirect()->route('basts.show', $bast)->with('success', 'BAST diterbitkan.');
    }

    public function show(Request $request, Bast $bast, DocumentTemplateService $renderer): Response
    {
        abort_unless($request->user()->can('spk.view'), 403);
        $bast->load(['project.outlet', 'project.client', 'vendor', 'spk', 'contract.terms', 'template']);
        if ($request->user()->hasRole('customer') && $bast->project->client_id !== $request->user()->client_id) {
            abort(403);
        }

        return Inertia::render('Bast/Show', [
            'bast' => $bast,
            'html' => $bast->template ? $renderer->render($bast->template, $bast->content_snapshot ?? $renderer->buildVariables($bast->project, $bast->vendor, null, $bast->spk, $bast)) : '',
        ]);
    }

    public function sign(Request $request, Bast $bast): RedirectResponse
    {
        abort_unless($request->user()->can('spk.sign'), 403);
        $request->validate(['party' => ['required', 'in:vendor,msc']]);

        if ($request->input('party') === 'msc') {
            $bast->update(['signed_msc_at' => now(), 'status' => 'ditandatangani']);
        } else {
            $bast->update(['signed_vendor_at' => now(), 'status' => 'ditandatangani']);
        }

        return back()->with('success', 'Tanda tangan dicatat.');
    }

    public function complete(Request $request, Bast $bast): RedirectResponse
    {
        abort_unless($request->user()->can('spk.issue') || $request->user()->can('spk.sign'), 403);
        $bast->update(['status' => 'selesai']);

        return back()->with('success', 'BAST selesai.');
    }

    public function pdf(Request $request, Bast $bast): \Illuminate\Http\Response
    {
        abort_unless($request->user()->can('spk.view'), 403);
        $bast->load(['project.outlet', 'project.client', 'vendor', 'contract', 'template']);
        if ($request->user()->hasRole('customer') && $bast->project->client_id !== $request->user()->client_id) {
            abort(403);
        }
        $html = $bast->template ? app(DocumentTemplateService::class)->render($bast->template, $bast->content_snapshot ?? []) : '';
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml('<html><body style="font-family:DejaVu Sans,sans-serif;font-size:12px">'.$html.'</body></html>', 'UTF-8');
        $dompdf->setPaper($bast->template?->paper ?? 'A4', $bast->template?->orientation ?? 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$bast->number.'.pdf"',
        ]);
    }
}
