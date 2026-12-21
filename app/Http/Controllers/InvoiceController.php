<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Project;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('invoice.view'), 403);
        $projectIds = Project::query()->forUser($request->user())->pluck('id');
        $query = Invoice::query()->whereIn('project_id', $projectIds)
            ->with(['project:id,code,title,outlet_id,client_id', 'project.outlet:id,name', 'client:id,name'])
            ->latest('issue_date');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $rows = $query->paginate(15)->withQueryString();
        $netto = fn (Invoice $i) => $request->user()->hasRole(['customer', 'spv', 'admin']) ? (float) $i->subtotal : (float) $i->subtotal;
        $rows->through(fn (Invoice $i) => $i->setAttribute('remaining', $i->remaining()));

        return Inertia::render('Invoices/Index', [
            'invoices' => $rows,
            'filters' => $request->only(['status']),
            'canManage' => $request->user()->can('invoice.manage'),
            'canApprove' => $request->user()->can('invoice.approve'),
        ]);
    }

    public function show(Request $request, Invoice $invoice): Response
    {
        abort_unless($request->user()->can('invoice.view'), 403);
        $invoice->load(['project.outlet:id,name,address,city', 'client:id,name,pic_name,address', 'items', 'payments']);

        if ($request->user()->hasRole('customer') && $invoice->project->client_id !== $request->user()->client_id) {
            abort(403);
        }

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice,
            'canManage' => $request->user()->can('invoice.manage'),
        ]);
    }

    public function pdf(Request $request, Invoice $invoice): \Illuminate\Http\Response
    {
        abort_unless($request->user()->can('invoice.view'), 403);
        $invoice->load(['project.outlet', 'client', 'items']);
        if ($request->user()->hasRole('customer') && $invoice->project->client_id !== $request->user()->client_id) {
            abort(403);
        }
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('exports.invoice', ['invoice' => $invoice])->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$invoice->number.'.pdf"',
        ]);
    }
}
