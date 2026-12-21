<?php

declare(strict_types=1);

use App\Http\Controllers\Accounting\CoaController;
use App\Http\Controllers\Accounting\JournalController;
use App\Http\Controllers\Accounting\PeriodController;
use App\Http\Controllers\Accounting\ReportController as AccountingReportController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BastController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\CostControlController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentTemplateController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceWriteController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\ProjectClosingController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectExportController;
use App\Http\Controllers\RabController;
use App\Http\Controllers\RecurringExpenseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\SpkController;
use App\Http\Controllers\TerminController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorBillController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome'))->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/outlets', [OutletController::class, 'index'])->name('outlets.index');
    Route::get('/outlets/{outlet}', [OutletController::class, 'show'])->name('outlets.show');
    Route::post('/outlets', [OutletController::class, 'store'])->name('outlets.store');
    Route::put('/outlets/{outlet}', [OutletController::class, 'update'])->name('outlets.update');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

    Route::get('/contracts', [ContractController::class, 'index'])->name('contracts.index');
    Route::post('/contracts', [ContractController::class, 'store'])->name('contracts.store');
    Route::get('/contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
    Route::post('/contracts/{contract}/pay', [ContractController::class, 'pay'])->name('contracts.pay');
    Route::post('/termin', [TerminController::class, 'store'])->name('termin.store');

    Route::get('/projects/{project}/rab/create', [RabController::class, 'create'])->name('rab.create');
    Route::post('/projects/{project}/rab', [RabController::class, 'store'])->name('rab.store');
    Route::post('/rab-versions/{version}/approve', [RabController::class, 'approve'])->name('rab.approve');
    Route::post('/projects/{project}/hpp', [RabController::class, 'storeHpp'])->name('hpp.store');

    Route::post('/projects/{project}/progress', [ProgressController::class, 'store'])->name('progress.store');
    Route::get('/projects/{project}/timeline', [TimelineController::class, 'show'])->name('timeline.show');
    Route::post('/projects/{project}/timeline', [TimelineController::class, 'store'])->name('timeline.store');
    Route::post('/projects/{project}/checklists', [ChecklistController::class, 'store'])->name('checklists.store');
    Route::get('/projects/{project}/issues', [ChecklistController::class, 'issues'])->name('issues.index');
    Route::post('/projects/{project}/issues', [ChecklistController::class, 'storeIssue'])->name('issues.store');

    Route::get('/projects/{project}/cost-control', [CostControlController::class, 'show'])->name('cost-control.show');
    Route::get('/projects/{project}/closing', [ProjectClosingController::class, 'show'])->name('projects.closing');
    Route::post('/projects/{project}/closing', [ProjectClosingController::class, 'store'])->name('projects.closing.store');
    Route::post('/project-closings/{closing}/approve', [ProjectClosingController::class, 'approve'])->name('project-closings.approve');
    Route::get('/cost-control', [CostControlController::class, 'index'])->name('cost-control.index');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    Route::get('/master', [MasterDataController::class, 'index'])->name('master.index');
    Route::post('/master/clients', [MasterDataController::class, 'storeClient'])->name('master.clients.store');
    Route::put('/master/clients/{client}', [MasterDataController::class, 'updateClient'])->name('master.clients.update');
    Route::delete('/master/clients/{client}', [MasterDataController::class, 'destroyClient'])->name('master.clients.destroy');
    Route::post('/master/vendors', [MasterDataController::class, 'storeVendor'])->name('master.vendors.store');
    Route::put('/master/vendors/{vendor}', [MasterDataController::class, 'updateVendor'])->name('master.vendors.update');
    Route::delete('/master/vendors/{vendor}', [MasterDataController::class, 'destroyVendor'])->name('master.vendors.destroy');
    Route::post('/master/categories', [MasterDataController::class, 'storeCategory'])->name('master.categories.store');
    Route::put('/master/categories/{category}', [MasterDataController::class, 'updateCategory'])->name('master.categories.update');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
    Route::put('/users/{user}/projects', [UserController::class, 'assignProjects'])->name('users.projects');

    Route::get('/recurring', [RecurringExpenseController::class, 'index'])->name('recurring.index');
    Route::post('/recurring', [RecurringExpenseController::class, 'store'])->name('recurring.store');
    Route::post('/recurring/{recurring}/toggle', [RecurringExpenseController::class, 'toggle'])->name('recurring.toggle');
    Route::post('/recurring/run', [RecurringExpenseController::class, 'run'])->name('recurring.run');

    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::post('/finance/transactions', [FinanceController::class, 'store'])->name('finance.store');
    Route::put('/finance/transactions/{transaction}', [FinanceController::class, 'update'])->name('finance.update');
    Route::delete('/finance/transactions/{transaction}', [FinanceController::class, 'destroy'])->name('finance.destroy');
    Route::post('/finance/transfer', [FinanceController::class, 'transfer'])->name('finance.transfer');

    Route::get('/banks', [BankController::class, 'index'])->name('banks.index');
    Route::post('/banks', [BankController::class, 'store'])->name('banks.store');
    Route::post('/banks/accounts', [BankController::class, 'storeAccount'])->name('banks.accounts.store');
    Route::post('/cash-accounts', [BankController::class, 'storeCashAccount'])->name('cash-accounts.store');
    Route::post('/banks/reconciliations', [BankController::class, 'storeReconciliation'])->name('banks.reconciliations.store');
    Route::get('/cash-accounts', [BankController::class, 'cashAccounts'])->name('cash-accounts.index');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::post('/projects/{project}/invoices', [InvoiceWriteController::class, 'store'])->name('invoices.store');
    Route::post('/invoices/{invoice}/approve', [InvoiceWriteController::class, 'approve'])->name('invoices.approve');
    Route::post('/invoices/{invoice}/pay', [InvoiceWriteController::class, 'pay'])->name('invoices.pay');

    Route::get('/spks', [SpkController::class, 'index'])->name('spks.index');
    Route::get('/projects/{project}/spk/create', [SpkController::class, 'create'])->name('spks.create');
    Route::post('/projects/{project}/spk', [SpkController::class, 'store'])->name('spks.store');
    Route::get('/spks/{spk}', [SpkController::class, 'show'])->name('spks.show');
    Route::get('/spks/{spk}/pdf', [SpkController::class, 'pdf'])->name('spks.pdf');
    Route::post('/spks/{spk}/sign', [SpkController::class, 'sign'])->name('spks.sign');
    Route::post('/spks/{spk}/complete', [SpkController::class, 'complete'])->name('spks.complete');

    Route::get('/basts', [BastController::class, 'index'])->name('basts.index');
    Route::get('/projects/{project}/bast/create', [BastController::class, 'create'])->name('basts.create');
    Route::post('/projects/{project}/bast', [BastController::class, 'store'])->name('basts.store');
    Route::get('/basts/{bast}', [BastController::class, 'show'])->name('basts.show');
    Route::get('/basts/{bast}/pdf', [BastController::class, 'pdf'])->name('basts.pdf');
    Route::post('/basts/{bast}/sign', [BastController::class, 'sign'])->name('basts.sign');
    Route::post('/basts/{bast}/complete', [BastController::class, 'complete'])->name('basts.complete');

    Route::get('/templates', [DocumentTemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates', [DocumentTemplateController::class, 'store'])->name('templates.store');
    Route::put('/templates/{template}', [DocumentTemplateController::class, 'update'])->name('templates.update');

    Route::get('/materials', [MaterialController::class, 'index'])->name('materials.index');
    Route::get('/materials/create', [MaterialController::class, 'create'])->name('materials.create');
    Route::post('/materials', [MaterialController::class, 'storeMaterial'])->name('materials.store-material');
    Route::post('/materials/transactions', [MaterialController::class, 'store'])->name('materials.store');
    Route::post('/materials/transactions/{materialTransaction}/approve', [MaterialController::class, 'approve'])->name('materials.approve');
    Route::post('/materials/transactions/{materialTransaction}/reject', [MaterialController::class, 'reject'])->name('materials.reject');

    Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
    Route::post('/imports', [ImportController::class, 'store'])->name('imports.store');
    Route::get('/projects/{project}/export', [ProjectExportController::class, 'pdf'])->name('projects.export');
    Route::get('/outlets/{outlet}/export', [ProjectExportController::class, 'outlet'])->name('outlets.export');

    Route::get('/payables', [VendorBillController::class, 'index'])->name('payables.index');
    Route::post('/payables', [VendorBillController::class, 'store'])->name('payables.store');
    Route::post('/payables/{bill}/pay', [VendorBillController::class, 'pay'])->name('payables.pay');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/projects.csv', [ReportExportController::class, 'projectsCsv'])->name('reports.projects.csv');
    Route::get('/reports/invoices.csv', [ReportExportController::class, 'invoicesCsv'])->name('reports.invoices.csv');

    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::get('/coa', [CoaController::class, 'index'])->name('coa.index');
        Route::post('/coa', [CoaController::class, 'store'])->name('coa.store');
        Route::put('/coa/{account}', [CoaController::class, 'update'])->name('coa.update');
        Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
        Route::get('/journals/create', [JournalController::class, 'create'])->name('journals.create');
        Route::post('/journals', [JournalController::class, 'store'])->name('journals.store');
        Route::get('/journals/{entry}', [JournalController::class, 'show'])->name('journals.show');
        Route::post('/journals/{entry}/post', [JournalController::class, 'post'])->name('journals.post');
        Route::post('/journals/{entry}/void', [JournalController::class, 'void'])->name('journals.void');
        Route::get('/reports/trial-balance', [AccountingReportController::class, 'trialBalance'])->name('reports.trial-balance');
        Route::get('/reports/balance-sheet', [AccountingReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
        Route::get('/reports/income-statement', [AccountingReportController::class, 'incomeStatement'])->name('reports.income-statement');
        Route::get('/periods', [PeriodController::class, 'index'])->name('periods.index');
        Route::post('/periods', [PeriodController::class, 'store'])->name('periods.store');
        Route::post('/periods/{period}/close', [PeriodController::class, 'close'])->name('periods.close');
        Route::post('/periods/{period}/reopen', [PeriodController::class, 'reopen'])->name('periods.reopen');
        Route::post('/periods/{period}/depreciation', [PeriodController::class, 'runDepreciation'])->name('periods.depreciation');
        Route::post('/assets', [PeriodController::class, 'storeAsset'])->name('assets.store');
        Route::post('/taxes', [PeriodController::class, 'storeTax'])->name('taxes.store');
    });
});

require __DIR__.'/auth.php';
