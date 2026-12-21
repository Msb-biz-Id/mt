<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DocumentTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DocumentTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('template.manage') || $request->user()->can('spk.view'), 403);

        return Inertia::render('Templates/Index', [
            'templates' => DocumentTemplate::query()->orderBy('kind')->orderBy('name')->get(),
            'canManage' => $request->user()->can('template.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('template.manage'), 403);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:document_templates,code'],
            'name' => ['required', 'string', 'max:255'],
            'kind' => ['required', Rule::in(['spk', 'bast'])],
            'procurement_type' => ['required', Rule::in(['baru'])],
            'body_html' => ['required', 'string'],
            'paper' => ['required', Rule::in(['a4', 'legal', 'a5'])],
            'orientation' => ['required', Rule::in(['portrait', 'landscape'])],
        ]);
        DocumentTemplate::create($data + [
            'variables' => ['spk_number', 'bast_number', 'project_title', 'outlet_name', 'outlet_address', 'client_name', 'client_pic', 'vendor_name', 'vendor_address', 'vendor_pic', 'vendor_phone', 'contract_value', 'scope_of_work', 'rab_summary_table', 'term_summary_table', 'start_date', 'end_date', 'handover_date', 'welfare_period_start', 'welfare_period_end', 'company_name', 'company_address', 'signatory_msc_name', 'signatory_msc_title'],
            'is_default' => false,
            'is_active' => true,
            'version' => 1,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Template ditambahkan.');
    }

    public function update(Request $request, DocumentTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->can('template.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'body_html' => ['required', 'string'],
            'paper' => ['required', Rule::in(['a4', 'legal', 'a5'])],
            'orientation' => ['required', Rule::in(['portrait', 'landscape'])],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ]);
        if (! empty($data['is_default'])) {
            DocumentTemplate::query()->where('kind', $template->kind)->update(['is_default' => false]);
        }
        $template->update($data + ['version' => $template->version + 1]);

        return back()->with('success', 'Template diperbarui (versi baru).');
    }
}
