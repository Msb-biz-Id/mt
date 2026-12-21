<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BudgetItem;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\VendorBill;

class CostControlService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(Project $project): array
    {
        $items = BudgetItem::query()->where('project_id', $project->id)->orderBy('sort')->get();

        $realisasi = Transaction::query()
            ->where('project_id', $project->id)
            ->where('type', 'keluar')
            ->whereNotNull('budget_item_id')
            ->selectRaw('budget_item_id, SUM(amount) as total')
            ->groupBy('budget_item_id')
            ->pluck('total', 'budget_item_id');

        $bills = VendorBill::query()->where('project_id', $project->id);
        $komitmen = (float) (clone $bills)->sum('amount') - (float) (clone $bills)->sum('paid_amount');

        $rows = $items->map(function (BudgetItem $item) use ($realisasi) {
            $actual = (float) ($realisasi[$item->id] ?? 0);
            $budget = (float) $item->budget_amount;
            $status = $actual > $budget ? 'merah' : ($budget > 0 && $actual / $budget > 0.85 ? 'kuning' : 'hijau');

            return [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'sub_group' => $item->sub_group,
                'budget' => $budget,
                'actual' => $actual,
                'variance' => $budget - $actual,
                'percent' => $budget > 0 ? round($actual / $budget * 100, 2) : 0.0,
                'status' => $status,
            ];
        });

        $totalBudget = (float) $items->sum('budget_amount');
        $totalActual = (float) $rows->sum('actual');
        $nilaiKontrak = (float) ($project->rab_total > 0 ? $project->rab_total : $project->hpp_total);

        return [
            'rows' => $rows->values(),
            'total_budget' => $totalBudget,
            'total_actual' => $totalActual,
            'total_komitmen' => $komitmen,
            'total_biaya' => $totalActual + $komitmen,
            'proyeksi_laba' => $nilaiKontrak - ($totalActual + $komitmen),
            'nilai_kontrak' => $nilaiKontrak,
            'overbudget' => $rows->where('status', 'merah')->count(),
        ];
    }

    /**
     * @return array<string, float>
     */
    public function directCost(Project $project): array
    {
        $rows = Transaction::query()
            ->where('transactions.project_id', $project->id)
            ->where('transactions.type', 'keluar')
            ->whereNull('transactions.deleted_at')
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw('categories.cost_group, SUM(transactions.amount) as total')
            ->groupBy('categories.cost_group')
            ->pluck('total', 'cost_group');

        $bahan = (float) ($rows['bahan'] ?? 0);
        $upah = (float) ($rows['upah'] ?? 0);
        $alat = (float) ($rows['alat'] ?? 0);
        $subkon = (float) ($rows['subkon'] ?? 0);
        $overhead = (float) ($rows['overhead'] ?? 0);

        return [
            'bahan' => $bahan,
            'upah' => $upah,
            'alat' => $alat,
            'subkon' => $subkon,
            'overhead' => $overhead,
            'total_langsung' => $bahan + $upah + $alat + $subkon,
            'total' => $bahan + $upah + $alat + $subkon + $overhead,
        ];
    }

    /**
     * @return array<string, float>
     */
    public function cashBridge(Project $project): array
    {
        $nilaiKontrak = (float) ($project->rab_total > 0 ? $project->rab_total : $project->hpp_total);
        $masuk = (float) Transaction::query()->where('project_id', $project->id)->where('type', 'masuk')->sum('amount');
        $keluar = (float) Transaction::query()->where('project_id', $project->id)->where('type', 'keluar')->sum('amount');

        $invoiced = (float) $project->invoices()->sum('subtotal');
        $paid = (float) $project->invoices()->sum('paid_amount');
        $piutang = max(0.0, $invoiced - $paid);

        $billed = (float) VendorBill::query()->where('project_id', $project->id)->sum('amount');
        $billPaid = (float) VendorBill::query()->where('project_id', $project->id)->sum('paid_amount');
        $hutang = max(0.0, $billed - $billPaid);

        return [
            'nilai_kontrak' => $nilaiKontrak,
            'kas_masuk' => $masuk,
            'kas_keluar' => $keluar,
            'saldo_kas' => $masuk - $keluar,
            'piutang' => $piutang,
            'hutang' => $hutang,
            'selisih' => round(($masuk - $keluar) + $piutang - $hutang, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function globalSummary(): array
    {
        $projects = Project::query()
            ->select(['id', 'code', 'title', 'procurement_type', 'rab_total', 'hpp_total', 'status'])
            ->withSum(['transactions as kas_masuk' => fn ($q) => $q->where('type', 'masuk')], 'amount')
            ->withSum(['transactions as kas_keluar' => fn ($q) => $q->where('type', 'keluar')], 'amount')
            ->get();

        $budgetByProject = BudgetItem::query()
            ->selectRaw('project_id, SUM(budget_amount) as total')
            ->groupBy('project_id')
            ->pluck('total', 'project_id');

        $actualByProject = Transaction::query()
            ->where('type', 'keluar')
            ->whereNotNull('budget_item_id')
            ->selectRaw('project_id, SUM(amount) as total')
            ->groupBy('project_id')
            ->pluck('total', 'project_id');

        $rows = $projects->map(function (Project $project) use ($budgetByProject, $actualByProject) {
            $nilai = (float) ($project->rab_total > 0 ? $project->rab_total : $project->hpp_total);
            $biaya = (float) ($actualByProject[$project->id] ?? 0);

            return [
                'id' => $project->id,
                'code' => $project->code,
                'title' => $project->title,
                'procurement_type' => $project->procurement_type,
                'nilai_kontrak' => $nilai,
                'budget' => (float) ($budgetByProject[$project->id] ?? 0),
                'biaya' => $biaya,
                'kas_masuk' => (float) ($project->kas_masuk ?? 0),
                'kas_keluar' => (float) ($project->kas_keluar ?? 0),
                'proyeksi_laba' => $nilai - $biaya,
            ];
        });

        return [
            'projects' => $rows->values(),
            'total_nilai_kontrak' => (float) $rows->sum('nilai_kontrak'),
            'total_kas_masuk' => (float) $rows->sum('kas_masuk'),
            'total_kas_keluar' => (float) $rows->sum('kas_keluar'),
            'total_proyeksi_laba' => (float) $rows->sum('proyeksi_laba'),
        ];
    }
}
