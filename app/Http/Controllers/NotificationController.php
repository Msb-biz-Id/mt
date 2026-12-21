<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bast;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Spk;
use App\Models\TimelineItem;
use App\Models\VendorBill;
use App\Services\CashAccountService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request, CashAccountService $cash): Response
    {
        $user = $request->user();
        $isCustomer = $user->hasRole('customer');
        $projectIds = Project::query()->forUser($user)->pluck('id');
        $items = [];

        if (! $isCustomer) {
            foreach (Invoice::query()->whereIn('project_id', $projectIds)->whereIn('status', ['draft', 'sent', 'partial', 'approved', 'overdue'])->whereDate('due_date', '<', now())->with('project:id,title')->get() as $inv) {
                $items[] = ['type' => 'invoice_overdue', 'level' => 'red', 'title' => 'Invoice jatuh tempo: '.$inv->number, 'body' => $inv->project?->title ?? '', 'href' => '/invoices/'.$inv->id];
            }
            foreach (VendorBill::query()->whereIn('project_id', $projectIds)->whereIn('status', ['open', 'partial', 'overdue'])->whereDate('due_date', '<', now())->with('vendor:id,name')->get() as $bill) {
                $items[] = ['type' => 'bill_overdue', 'level' => 'red', 'title' => 'Hutang vendor jatuh tempo: '.$bill->number, 'body' => $bill->vendor?->name ?? '', 'href' => '/payables'];
            }
            foreach ($cash->balances()->filter(fn ($a) => $a['balance'] < 0) as $acc) {
                $items[] = ['type' => 'negative_balance', 'level' => 'red', 'title' => 'Saldo akun minus: '.$acc['name'], 'body' => 'Rp '.number_format($acc['balance'], 0, ',', '.'), 'href' => '/cash-accounts'];
            }
        }

        foreach (Spk::query()->whereIn('project_id', $projectIds)->whereIn('status', ['terbit', 'ditandatangani'])->with('project:id,title')->get() as $spk) {
            $items[] = ['type' => 'spk_pending', 'level' => 'amber', 'title' => 'SPK menunggu tanda tangan: '.$spk->number, 'body' => $spk->project?->title ?? '', 'href' => '/spks/'.$spk->id];
        }
        foreach (Bast::query()->whereIn('project_id', $projectIds)->whereIn('status', ['terbit', 'ditandatangani'])->with('project:id,title')->get() as $bast) {
            $items[] = ['type' => 'bast_pending', 'level' => 'amber', 'title' => 'BAST belum selesai: '.$bast->number, 'body' => $bast->project?->title ?? '', 'href' => '/basts/'.$bast->id];
        }
        foreach (TimelineItem::query()->whereHas('timeline', fn ($q) => $q->whereIn('project_id', $projectIds))->whereDate('end_date', '<', now())->where('progress_percent', '<', 100)->with('timeline.project:id,title')->limit(20)->get() as $ti) {
            $items[] = ['type' => 'timeline_late', 'level' => 'amber', 'title' => 'Timeline terlambat: '.$ti->name, 'body' => $ti->timeline?->project?->title ?? '', 'href' => '/projects/'.($ti->timeline?->project_id ?? '')];
        }

        return Inertia::render('Notifications/Index', ['notifications' => $items]);
    }
}
