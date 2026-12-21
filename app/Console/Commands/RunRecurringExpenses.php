<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\RecurringExpenseService;
use Illuminate\Console\Command;

class RunRecurringExpenses extends Command
{
    protected $signature = 'expenses:run-recurring';

    protected $description = 'Buat transaksi untuk biaya rutin yang jatuh tempo';

    public function handle(RecurringExpenseService $service): int
    {
        $count = $service->runDue();
        $this->info("{$count} transaksi rutin dibuat.");

        return self::SUCCESS;
    }
}
