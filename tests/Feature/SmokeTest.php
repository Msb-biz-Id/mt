<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bast;
use App\Models\Contract;
use App\Models\DocumentTemplate;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Spk;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBill;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_open_all_main_pages(): void
    {
        $admin = User::where('email', 'admin@multiverse.test')->firstOrFail();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();
        $renov = Project::where('procurement_type', 'renovasi')->firstOrFail();
        $pengadaan = Project::where('procurement_type', 'pengadaan')->firstOrFail();

        $urls = [
            '/dashboard', '/outlets', "/outlets/{$project->outlet_id}", '/projects',
            "/projects/{$project->id}", "/projects/{$renov->id}", "/projects/{$pengadaan->id}",
            "/projects/{$project->id}/rab/create", "/projects/{$project->id}/timeline",
            "/projects/{$project->id}/issues", '/master', '/finance', '/banks', '/cash-accounts',
            '/invoices', '/spks', "/projects/{$project->id}/spk/create", '/basts', "/projects/{$project->id}/bast/create",
            '/materials', '/payables', '/users',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_direktur_can_open_cost_control_reports_and_accounting(): void
    {
        $direktur = User::where('email', 'direktur@multiverse.test')->firstOrFail();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();

        foreach ([
            '/cost-control', "/projects/{$project->id}/cost-control", '/reports',
            '/accounting/coa', '/accounting/journals', '/accounting/journals/create',
            '/accounting/reports/trial-balance', '/accounting/reports/balance-sheet',
            '/accounting/reports/income-statement', '/accounting/periods',
        ] as $url) {
            $this->actingAs($direktur)->get($url)->assertOk();
        }
    }

    public function test_akuntan_can_open_accounting_but_not_rab_approve(): void
    {
        $akuntan = User::where('email', 'akuntan@multiverse.test')->firstOrFail();
        $this->actingAs($akuntan)->get('/accounting/coa')->assertOk();
        $this->actingAs($akuntan)->get('/accounting/reports/trial-balance')->assertOk();
        $this->assertFalse($akuntan->can('rab.approve'));
    }

    public function test_customer_cannot_open_internal_finance_or_cost_control(): void
    {
        $customer = User::where('email', 'customer@multiverse.test')->firstOrFail();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();

        $this->actingAs($customer)->get("/projects/{$project->id}/cost-control")->assertForbidden();
        $this->actingAs($customer)->get('/finance')->assertForbidden();
        $this->actingAs($customer)->get('/accounting/reports/trial-balance')->assertForbidden();
        $this->actingAs($customer)->get('/projects')->assertOk();
    }

    public function test_spk_and_bast_flow_and_invoice_flow(): void
    {
        $admin = User::where('email', 'admin@multiverse.test')->firstOrFail();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();
        $template = DocumentTemplate::where('kind', 'spk')->firstOrFail();
        $vendor = Vendor::firstOrFail();

        $this->actingAs($admin)->post("/projects/{$project->id}/spk", [
            'template_id' => $template->id,
            'vendor_id' => $vendor->id,
            'title' => 'SPK Test',
        ])->assertRedirect();

        $spk = Spk::firstOrFail();
        $this->actingAs($admin)->get("/spks/{$spk->id}")->assertOk();

        $this->actingAs($admin)->post("/projects/{$project->id}/invoices", [
            'invoice_type' => 'termin',
            'percent' => 30,
            'issue_date' => '2026-12-21',
        ])->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->actingAs($admin)->get("/invoices/{$invoice->id}")->assertOk();
        $this->actingAs($admin)->post("/invoices/{$invoice->id}/pay", [
            'date' => '2026-12-21',
            'amount' => 1000,
        ])->assertRedirect();
        $this->assertGreaterThan(0, (float) $invoice->fresh()->paid_amount);
    }

    public function test_payable_flow(): void
    {
        $admin = User::where('email', 'admin@multiverse.test')->firstOrFail();
        $vendor = Vendor::firstOrFail();
        $project = Project::firstOrFail();

        $this->actingAs($admin)->post('/payables', [
            'vendor_id' => $vendor->id,
            'project_id' => $project->id,
            'number' => 'BILL-001',
            'bill_date' => '2026-12-01',
            'due_date' => '2026-12-20',
            'amount' => 500000,
        ])->assertRedirect();

        $bill = VendorBill::firstOrFail();
        $this->actingAs($admin)->post("/payables/{$bill->id}/pay", [
            'date' => '2026-12-10',
            'amount' => 200000,
        ])->assertRedirect();
        $this->assertSame('partial', $bill->fresh()->status);
    }

    public function test_contracts_and_payments_and_spk_sign(): void
    {
        $admin = $this->admin();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();
        $vendor = Vendor::firstOrFail();

        $this->actingAs($admin)->get('/contracts')->assertOk();

        $this->actingAs($admin)->post('/contracts', [
            'project_id' => $project->id,
            'vendor_id' => $vendor->id,
            'kind' => 'vendor',
            'title' => 'Kontrak Test',
            'total_value' => 1000000,
            'fee_percent' => 3,
            'terms' => [['name' => 'DP', 'percent' => 50], ['name' => 'Pelunasan', 'percent' => 50]],
        ])->assertRedirect();

        $contract = Contract::where('title', 'Kontrak Test')->firstOrFail();
        $this->assertCount(2, $contract->terms);
        $this->actingAs($admin)->get("/contracts/{$contract->id}")->assertOk();

        $this->actingAs($admin)->post("/contracts/{$contract->id}/pay", [
            'date' => '2026-12-10', 'amount' => 250000, 'term_id' => $contract->terms->first()->id,
        ])->assertRedirect();
        $this->assertSame(1, $contract->payments()->count());

        $template = DocumentTemplate::where('kind', 'spk')->firstOrFail();
        $this->actingAs($admin)->post("/projects/{$project->id}/spk", [
            'template_id' => $template->id, 'vendor_id' => $vendor->id, 'title' => 'SPK Sign Test',
        ])->assertRedirect();
        $spk = Spk::where('title', 'SPK Sign Test')->firstOrFail();

        $direktur = $this->direktur();
        $this->actingAs($direktur)->post("/spks/{$spk->id}/sign", ['party' => 'vendor'])->assertRedirect();
        $this->actingAs($direktur)->post("/spks/{$spk->id}/sign", ['party' => 'msc'])->assertRedirect();
        $this->assertNotNull($spk->fresh()->signed_msc_at);
        $this->assertSame('ditandatangani', $spk->fresh()->status);

        $this->actingAs($admin)->put("/projects/{$project->id}", [
            'title' => $project->title, 'status' => 'aktif', 'procurement_type' => $project->procurement_type,
        ])->assertRedirect();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@multiverse.test')->firstOrFail();
    }

    private function direktur(): User
    {
        return User::where('email', 'direktur@multiverse.test')->firstOrFail();
    }

    public function test_audit_and_notifications_pages(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/notifications')->assertOk();
        $this->actingAs($admin)->get('/audit')->assertForbidden();

        $direktur = $this->direktur();
        $this->actingAs($direktur)->get('/audit')->assertOk();

        $spv = User::where('email', 'spv@multiverse.test')->firstOrFail();
        $this->actingAs($spv)->get('/audit')->assertForbidden();
        $this->actingAs($spv)->get('/notifications')->assertOk();
    }

    public function test_profile_update_and_password(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/profile')->assertOk();
        $this->actingAs($admin)->put('/profile', ['name' => 'Admin Baru', 'email' => $admin->email])->assertRedirect();
        $this->assertSame('Admin Baru', $admin->fresh()->name);
    }

    public function test_invoice_spk_bast_pdf_and_csv_reports(): void
    {
        $admin = $this->admin();
        $project = Project::where('procurement_type', 'baru')->firstOrFail();
        $vendor = Vendor::firstOrFail();
        $template = DocumentTemplate::where('kind', 'spk')->firstOrFail();

        $this->actingAs($admin)->post("/projects/{$project->id}/invoices", [
            'invoice_type' => 'termin', 'percent' => 10, 'issue_date' => '2026-12-05',
        ])->assertRedirect();
        $invoice = Invoice::latest('id')->firstOrFail();
        $pdf = $this->actingAs($admin)->get("/invoices/{$invoice->id}/pdf");
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));

        $this->actingAs($admin)->post("/projects/{$project->id}/spk", [
            'template_id' => $template->id, 'vendor_id' => $vendor->id, 'title' => 'SPK PDF Test',
        ])->assertRedirect();
        $spk = Spk::where('title', 'SPK PDF Test')->firstOrFail();
        $this->actingAs($admin)->get("/spks/{$spk->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $bastTemplate = DocumentTemplate::where('kind', 'bast')->firstOrFail();
        $this->actingAs($admin)->post("/projects/{$project->id}/bast", [
            'template_id' => $bastTemplate->id, 'vendor_id' => $vendor->id, 'spk_id' => $spk->id, 'title' => 'BAST PDF Test',
        ])->assertRedirect();
        $bast = Bast::where('title', 'BAST PDF Test')->firstOrFail();
        $this->actingAs($admin)->get("/basts/{$bast->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $direktur = $this->direktur();
        $this->actingAs($direktur)->get('/reports/projects.csv')->assertOk();
        $this->actingAs($direktur)->get('/reports/invoices.csv')->assertOk();
        $spv = User::where('email', 'spv@multiverse.test')->firstOrFail();
        $this->actingAs($spv)->get('/reports/projects.csv')->assertForbidden();
        $this->actingAs($spv)->get('/reports/invoices.csv')->assertForbidden();
    }
}
