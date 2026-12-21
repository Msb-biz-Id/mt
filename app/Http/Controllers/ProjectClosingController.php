<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectClosing;
use App\Models\VendorBill;
use App\Services\CostControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectClosingController extends Controller
{
    public function show(Request $request, Project $project, CostControlService $cost): Response
    {
        abort_unless($request->user()->can('project.manage') || $request->user()->can('finance.view_margin'), 403);

        $summary = $cost->summary($project);
        $bridge = $cost->cashBridge($project);
        $unpaidBills = VendorBill::query()->where('project_id', $project->id)->whereIn('status', ['open', 'partial', 'overdue'])->count();
        $unpaidInvoices = $project->invoices()->whereIn('status', ['draft', 'sent', 'partial', 'approved', 'overdue'])->count();

        $checks = [
            'ap_lunas' => $unpaidBills === 0,
            'ar_lunas' => $unpaidInvoices === 0,
            'tanpa_overbudget' => $summary['overbudget'] === 0,
        ];

        return Inertia::render('Projects/Closing', [
            'project' => $project->load('outlet:id,name,code'),
            'summary' => $summary,
            'bridge' => $bridge,
            'checks' => $checks,
            'closing' => ProjectClosing::query()->where('project_id', $project->id)->latest()->first(),
            'canClose' => $request->user()->can('project.manage'),
            'canApprove' => $request->user()->can('rab.approve'),
        ]);
    }

    public function store(Request $request, Project $project, CostControlService $cost): RedirectResponse
    {
        abort_unless($request->user()->can('project.manage'), 403);
        // Gate penutupan: semua hutang & piutang harus lunas
        $unpaidBills = VendorBill::query()->where('project_id', $project->id)->whereIn('status', ['open', 'partial', 'overdue'])->count();
        $unpaidInvoices = $project->invoices()->whereIn('status', ['draft', 'sent', 'partial', 'approved', 'overdue'])->count();
        if ($unpaidBills > 0 || $unpaidInvoices > 0) {
            return back()->with('error', "Belum bisa ditutup: {$unpaidBills} hutang vendor dan {$unpaidInvoices} invoice klien belum lunas.");
        }
        $summary = $cost->summary($project);
        $bridge = $cost->cashBridge($project);

        ProjectClosing::create([
            'project_id' => $project->id,
            'closed_by' => $request->user()->id,
            'closed_at' => now(),
            'laba_rugi_final' => $summary['proyeksi_laba'],
            'total_ap' => $bridge['hutang'],
            'total_ar' => $bridge['piutang'],
            'cash_final' => $bridge['saldo_kas'],
            'checklist_json' => ['overbudget' => $summary['overbudget']],
            'notes' => $request->input('notes'),
        ]);
        $project->update(['status' => 'selesai']);

        return back()->with('success', 'Proyek ditutup.');
    }

    public function approve(Request $request, ProjectClosing $closing): RedirectResponse
    {
        abort_unless($request->user()->can('rab.approve'), 403);
        $closing->update(['approved_by' => $request->user()->id]);

        return back()->with('success', 'Penutupan proyek di-approve.');
    }
}
