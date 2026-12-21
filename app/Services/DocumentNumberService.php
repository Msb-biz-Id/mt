<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bast;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\Spk;

class DocumentNumberService
{
    public function invoice(): string
    {
        $seq = (int) Invoice::query()->lockForUpdate()->max('id') + 1;

        return sprintf('INV-%05d', $seq);
    }

    public function spk(Project $project): string
    {
        $seq = (int) Spk::query()->lockForUpdate()->count() + 1;

        return sprintf('SPK-%05d/%s/%s', $seq, $project->outlet?->code ?? $project->code, now()->format('Y'));
    }

    public function bast(Project $project): string
    {
        $seq = (int) Bast::query()->lockForUpdate()->count() + 1;

        return sprintf('BAST-%05d/%s/%s', $seq, $project->outlet?->code ?? $project->code, now()->format('Y'));
    }

    public function purchaseOrder(): string
    {
        $seq = (int) PurchaseOrder::query()->count() + 1;

        return sprintf('PO-%05d', $seq);
    }

    public function journal(?string $year = null): string
    {
        $year ??= now()->format('Y');
        $seq = (int) JournalEntry::query()->whereYear('date', $year)->count() + 1;

        return sprintf('JE-%s-%05d', $year, $seq);
    }
}
