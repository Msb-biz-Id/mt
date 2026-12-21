<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\PeriodClosedException;
use App\Models\AccountingPeriod;
use App\Models\CashAccount;
use App\Models\Category;
use App\Models\ChartOfAccount;
use App\Models\Contract;
use App\Models\FixedAsset;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectClosing;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBill;
use App\Services\JournalService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoPostingAndClosingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@multiverse.test')->firstOrFail();
    }

    private function direktur(): User
    {
        return User::where('email', 'direktur@multiverse.test')->firstOrFail();
    }

    public function test_cash_transaction_auto_posts_balanced_journal(): void
    {
        $before = JournalEntry::count();
        $this->actingAs($this->admin())->post('/finance/transactions', [
            'project_id' => Project::firstOrFail()->id,
            'cash_account_id' => CashAccount::firstOrFail()->id,
            'date' => '2026-12-02',
            'type' => 'keluar',
            'category_id' => Category::where('code', 'OUT-MAT')->firstOrFail()->id,
            'amount' => 125000,
            'description' => 'Beli semen',
        ])->assertRedirect();

        $this->assertSame($before + 1, JournalEntry::count());
        $entry = JournalEntry::latest('id')->firstOrFail();
        $debit = (float) $entry->lines()->sum('debit');
        $credit = (float) $entry->lines()->sum('credit');
        $this->assertEqualsWithDelta($debit, $credit, 0.01);
    }

    public function test_invoice_and_payment_auto_post(): void
    {
        $admin = $this->admin();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();

        $this->actingAs($admin)->post("/projects/{$project->id}/invoices", [
            'invoice_type' => 'termin',
            'percent' => 10,
            'issue_date' => '2026-12-05',
        ])->assertRedirect();
        $invoice = Invoice::latest('id')->firstOrFail();
        $this->assertTrue(JournalEntry::where('reference_type', 'invoice')->where('reference_id', $invoice->id)->exists());

        $this->actingAs($admin)->post("/invoices/{$invoice->id}/pay", [
            'date' => '2026-12-06',
            'amount' => 100000,
        ])->assertRedirect();
        $this->assertTrue(JournalEntry::where('reference_type', 'invoice_payment')->exists());
    }

    public function test_vendor_bill_and_payment_auto_post(): void
    {
        $admin = $this->admin();
        $vendor = Vendor::firstOrFail();
        $this->actingAs($admin)->post('/payables', [
            'vendor_id' => $vendor->id,
            'number' => 'B-999',
            'bill_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'amount' => 250000,
        ])->assertRedirect();
        $bill = VendorBill::where('number', 'B-999')->firstOrFail();
        $this->assertTrue(JournalEntry::where('reference_type', 'vendor_bill')->where('reference_id', $bill->id)->exists());

        $this->actingAs($admin)->post("/payables/{$bill->id}/pay", ['date' => '2026-12-02', 'amount' => 50000])->assertRedirect();
        $this->assertTrue(JournalEntry::where('reference_type', 'vendor_bill_payment')->exists());
    }

    public function test_period_close_and_reopen(): void
    {
        $direktur = $this->direktur();
        $period = AccountingPeriod::firstOrFail();

        $this->actingAs($direktur)->post("/accounting/periods/{$period->id}/close")->assertRedirect();
        $this->assertSame('closed', $period->fresh()->status);

        $this->actingAs($direktur)->post("/accounting/periods/{$period->id}/reopen")->assertRedirect();
        $this->assertSame('open', $period->fresh()->status);
    }

    public function test_closed_period_blocks_journal(): void
    {
        $period = AccountingPeriod::firstOrFail();
        $period->update(['status' => 'closed']);

        $this->expectException(PeriodClosedException::class);
        app(JournalService::class)->create('2026-12-10', 'Blocked', [
            ['account_code' => '1110', 'debit' => 100, 'credit' => 0],
            ['account_code' => '4100', 'debit' => 0, 'credit' => 100],
        ]);
    }

    public function test_depreciation_run_and_asset_store(): void
    {
        $direktur = $this->direktur();
        $this->actingAs($direktur)->post('/accounting/assets', [
            'code' => 'AST-001',
            'name' => 'Mesin Potong',
            'acquisition_date' => '2026-11-01',
            'acquisition_cost' => 12000000,
            'salvage_value' => 0,
            'useful_life_months' => 12,
        ])->assertRedirect();
        $asset = FixedAsset::where('code', 'AST-001')->firstOrFail();

        $period = AccountingPeriod::firstOrFail();
        $this->actingAs($direktur)->post("/accounting/periods/{$period->id}/depreciation")->assertRedirect();

        $asset->refresh();
        $this->assertEqualsWithDelta(1000000, (float) $asset->accumulated_depreciation, 0.01);
        $this->assertEqualsWithDelta(11000000, (float) $asset->book_value, 0.01);
    }

    public function test_template_and_import_and_export_pages(): void
    {
        $admin = $this->admin();
        $project = Project::firstOrFail();

        $this->actingAs($admin)->get('/templates')->assertOk();
        $this->actingAs($admin)->get('/imports')->assertOk();
        $this->actingAs($admin)->get("/projects/{$project->id}/export")->assertOk();
        $this->actingAs($admin)->get("/outlets/{$project->outlet_id}/export")->assertOk();

        $this->actingAs($admin)->post('/imports', [
            'project_id' => $project->id,
            'csv' => "kategori;item;volume;satuan;harga\nBANGUNAN;Dinding;10;m2;100000",
        ])->assertRedirect();
    }

    public function test_project_closing_flow(): void
    {
        $admin = $this->admin();
        $direktur = $this->direktur();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();

        $this->actingAs($admin)->get("/projects/{$project->id}/closing")->assertOk();
        $this->actingAs($admin)->post("/projects/{$project->id}/closing", ['notes' => 'tutup'])->assertRedirect();
        $closing = ProjectClosing::latest('id')->firstOrFail();
        $this->assertSame('selesai', $project->fresh()->status);

        $this->actingAs($direktur)->post("/project-closings/{$closing->id}/approve")->assertRedirect();
        $this->assertNotNull($closing->fresh()->approved_by);
    }

    public function test_cash_account_store_and_user_project_assignment(): void
    {
        $admin = $this->admin();
        $project = Project::firstOrFail();

        $manajer = User::where('email', 'manajer@multiverse.test')->firstOrFail();
        $this->actingAs($manajer)->post('/cash-accounts', ['name' => 'Kas Lapangan', 'type' => 'kas_tunai', 'opening_balance' => 1000000])->assertRedirect();
        $this->assertDatabaseHas('cash_accounts', ['name' => 'Kas Lapangan']);

        $spv = User::where('email', 'spv@multiverse.test')->firstOrFail();
        $this->actingAs($admin)->put("/users/{$spv->id}/projects", ['project_ids' => [$project->id]])->assertRedirect();
        $this->assertTrue($spv->fresh()->projects()->where('projects.id', $project->id)->exists());
    }

    public function test_recurring_expense_and_contract_payment_creates_cashflow(): void
    {
        $admin = $this->admin();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();
        $cash = CashAccount::firstOrFail();
        $category = Category::where('type', 'keluar')->firstOrFail();

        $this->actingAs($admin)->post('/recurring', [
            'name' => 'Sewa Kendaraan',
            'project_id' => $project->id,
            'category_id' => $category->id,
            'cash_account_id' => $cash->id,
            'amount' => 1000000,
            'frequency' => 'monthly',
            'next_run_date' => now()->subDay()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($admin)->post('/recurring/run')->assertRedirect();
        $this->assertDatabaseHas('transactions', ['description' => 'Biaya rutin: Sewa Kendaraan']);

        $contract = Contract::firstOrFail();
        $txnBefore = Transaction::count();
        $this->actingAs($admin)->post("/contracts/{$contract->id}/pay", [
            'date' => '2026-12-15', 'amount' => 500000,
        ])->assertRedirect();
        $this->assertSame($txnBefore + 1, Transaction::count());
        $this->assertTrue(Payment::where('contract_id', $contract->id)->whereNotNull('transaction_id')->exists());
    }

    public function test_journal_void_and_coa_update(): void
    {
        $akuntan = User::where('email', 'akuntan@multiverse.test')->firstOrFail();
        $entry = app(JournalService::class)->create('2026-12-02', 'Test void', [
            ['account_code' => '1110', 'debit' => 1000, 'credit' => 0],
            ['account_code' => '3100', 'debit' => 0, 'credit' => 1000],
        ]);
        $this->actingAs($akuntan)->post("/accounting/journals/{$entry->id}/void")->assertRedirect();
        $this->assertSame('void', $entry->fresh()->status);

        $coa = ChartOfAccount::where('code', '1110')->firstOrFail();
        $this->actingAs($akuntan)->put("/accounting/coa/{$coa->id}", [
            'name' => 'Kas Tunai (diperbarui)', 'type' => 'aset', 'normal_balance' => 'debit', 'is_active' => true,
        ])->assertRedirect();
        $this->assertSame('Kas Tunai (diperbarui)', $coa->fresh()->name);
    }

    public function test_closing_gate_blocks_when_unpaid(): void
    {
        $admin = $this->admin();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();
        $vendor = Vendor::firstOrFail();
        $this->actingAs($admin)->post('/payables', [
            'vendor_id' => $vendor->id, 'project_id' => $project->id, 'number' => 'GATE-1',
            'bill_date' => '2026-12-01', 'due_date' => '2026-12-31', 'amount' => 100000,
        ])->assertRedirect();

        $this->actingAs($admin)->post("/projects/{$project->id}/closing")->assertRedirect();
        $this->assertDatabaseMissing('project_closings', ['project_id' => $project->id]);
    }
}
