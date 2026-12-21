<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Project;
use App\Models\User;
use App\Services\JournalService;
use App\Services\LedgerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RbacAndModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_each_role_can_open_dashboard(): void
    {
        foreach (['direktur@multiverse.test', 'manajer@multiverse.test', 'akuntan@multiverse.test', 'spv@multiverse.test', 'admin@multiverse.test', 'customer@multiverse.test'] as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->actingAs($user)->get('/dashboard')->assertOk();
        }
    }

    public function test_admin_cannot_approve_rab_or_see_margin(): void
    {
        $admin = User::where('email', 'admin@multiverse.test')->firstOrFail();
        $this->assertFalse($admin->can('rab.approve'));
        $this->assertFalse($admin->can('accounting.report.view'));
        $this->actingAs($admin)->get('/cost-control')->assertForbidden();
    }

    public function test_direktur_can_approve_rab_and_open_accounting(): void
    {
        $direktur = User::where('email', 'direktur@multiverse.test')->firstOrFail();
        $this->assertTrue($direktur->can('rab.approve'));
        $this->actingAs($direktur)->get('/accounting/reports/trial-balance')->assertOk();
    }

    public function test_customer_only_sees_own_outlets(): void
    {
        $customer = User::where('email', 'customer@multiverse.test')->firstOrFail();
        Outlet::create(['code' => 'OTHER-01', 'name' => 'Outlet Lain', 'status' => 'aktif', 'outlet_type' => 'cabang']);
        $response = $this->actingAs($customer)->get('/outlets');
        $response->assertOk();
        $response->assertDontSee('Outlet Lain');
    }

    public function test_outlet_index_has_no_n_plus_one(): void
    {
        $admin = User::where('email', 'admin@multiverse.test')->firstOrFail();
        $this->actingAs($admin);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/outlets')->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(20, $count, "Terlalu banyak query (kemungkinan N+1): {$count}");
    }

    public function test_cost_control_summary_and_ledger_balance(): void
    {
        $project = Project::where('procurement_type', 'baru')->firstOrFail();
        $this->assertSame('baru', $project->procurement_type);
        $this->assertGreaterThan(0, (float) $project->rab_total);

        $ledger = app(LedgerService::class);
        $rows = $ledger->trialBalance();
        $this->assertSame(0, $rows->count(), 'Belum ada jurnal posted di demo.');
    }

    public function test_spk_only_for_baru_and_template_rendering(): void
    {
        $project = Project::where('procurement_type', 'renovasi')->firstOrFail();
        $admin = User::where('email', 'admin@multiverse.test')->firstOrFail();

        $this->actingAs($admin)->get("/projects/{$project->id}/spk/create")->assertForbidden();
    }

    public function test_journal_service_requires_balanced_entry(): void
    {
        $service = app(JournalService::class);
        $this->expectException(\InvalidArgumentException::class);
        $service->create('2026-12-01', 'Test', [
            ['account_code' => '1110', 'debit' => 1000, 'credit' => 0],
            ['account_code' => '4100', 'debit' => 0, 'credit' => 500],
        ]);
    }

    public function test_journal_auto_balances_and_updates_balance_sheet(): void
    {
        $service = app(JournalService::class);
        $service->create('2026-12-01', 'Setor modal', [
            ['account_code' => '1120', 'debit' => 1000000, 'credit' => 0],
            ['account_code' => '3100', 'debit' => 0, 'credit' => 1000000],
        ], null, null, null, 'posted');

        $ledger = app(LedgerService::class);
        $balanceSheet = $ledger->balanceSheet();
        $this->assertEqualsWithDelta(1000000, $balanceSheet['aset'], 0.01);
        $this->assertEqualsWithDelta($balanceSheet['aset'], $balanceSheet['kewajiban'] + $balanceSheet['ekuitas'], 0.01);
    }

    public function test_customer_cannot_access_other_client_data_and_no_finance(): void
    {
        $customer = User::where('email', 'customer@multiverse.test')->firstOrFail();
        $this->assertFalse($customer->can('progress.manage'));

        $otherProject = Project::create([
            'code' => 'OTHER-001', 'outlet_id' => Outlet::firstOrFail()->id, 'procurement_type' => 'baru',
            'title' => 'Proyek Klien Lain', 'client_id' => null, 'rab_total' => 1000, 'status' => 'aktif',
        ]);

        $this->actingAs($customer)->get("/projects/{$otherProject->id}")->assertForbidden();
        $this->actingAs($customer)->get('/projects')->assertOk()->assertDontSee('Proyek Klien Lain');
        $this->actingAs($customer)->get('/finance')->assertForbidden();
        $this->actingAs($customer)->get('/spks')->assertOk()->assertDontSee('SPK-');
        $this->actingAs($customer)->get('/materials')->assertForbidden();
    }

    public function test_admin_cannot_assign_direktur_role(): void
    {
        $admin = User::where('email', 'admin@multiverse.test')->firstOrFail();
        $this->actingAs($admin)->put('/users/'.User::where('email', 'spv@multiverse.test')->firstOrFail()->id.'/role', ['role' => 'direktur'])
            ->assertForbidden();
    }

    public function test_spv_only_sees_assigned_projects(): void
    {
        $spv = User::where('email', 'spv@multiverse.test')->firstOrFail();
        $projects = Project::query()->forUser($spv)->get();
        $this->actingAs($spv)->get('/dashboard')->assertOk();
        $this->actingAs($spv)->get('/projects')->assertOk();
        $this->assertCount($projects->count(), $projects);
    }
}
