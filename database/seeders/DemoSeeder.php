<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BudgetItem;
use App\Models\CashAccount;
use App\Models\Category;
use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractTerm;
use App\Models\HppItem;
use App\Models\Outlet;
use App\Models\Project;
use App\Models\RabCategory;
use App\Models\RabItem;
use App\Models\RabVersion;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $client = Client::firstOrCreate(
            ['name' => 'PT Anugerah Semesta Raya'],
            ['pic_name' => 'BASHOFI', 'phone' => '081200000000', 'purchase_request_no' => '063/ASR/PP/XI/2026'],
        );

        $direktur = User::firstOrCreate(['email' => 'direktur@multiverse.test'], ['name' => 'Direktur', 'password' => Hash::make('password'), 'is_active' => true]);
        $direktur->syncRoles(['direktur']);

        $manajer = User::firstOrCreate(['email' => 'manajer@multiverse.test'], ['name' => 'Manajer', 'password' => Hash::make('password'), 'is_active' => true]);
        $manajer->syncRoles(['manajer']);

        $akuntan = User::firstOrCreate(['email' => 'akuntan@multiverse.test'], ['name' => 'Akuntan', 'password' => Hash::make('password'), 'is_active' => true]);
        $akuntan->syncRoles(['akuntan']);

        $spv = User::firstOrCreate(['email' => 'spv@multiverse.test'], ['name' => 'SPV', 'password' => Hash::make('password'), 'is_active' => true]);
        $spv->syncRoles(['spv']);

        $admin = User::firstOrCreate(['email' => 'admin@multiverse.test'], ['name' => 'Admin', 'password' => Hash::make('password'), 'is_active' => true]);
        $admin->syncRoles(['admin']);

        $customer = User::firstOrCreate(['email' => 'customer@multiverse.test'], ['name' => 'Customer ASR', 'password' => Hash::make('password'), 'client_id' => $client->id, 'is_active' => true]);
        $customer->syncRoles(['customer']);

        $bca = Bank::firstOrCreate(['code' => 'BCA'], ['name' => 'Bank Central Asia', 'short_name' => 'BCA']);
        $mandiri = Bank::firstOrCreate(['code' => 'MDR'], ['name' => 'Bank Mandiri', 'short_name' => 'Mandiri']);

        $bcaAcc = BankAccount::firstOrCreate(
            ['account_number' => '1234567890'],
            ['bank_id' => $bca->id, 'account_name' => 'PT Multiverse Superior Construction', 'purpose' => 'operasional', 'opening_balance' => 150000000, 'opening_date' => '2026-11-01'],
        );
        $mdrAcc = BankAccount::firstOrCreate(
            ['account_number' => '9876543210'],
            ['bank_id' => $mandiri->id, 'account_name' => 'PT Multiverse Superior Construction', 'purpose' => 'proyek', 'opening_balance' => 50000000, 'opening_date' => '2026-11-01'],
        );

        $cashBca = CashAccount::firstOrCreate(['name' => 'BCA Operasional'], ['type' => 'bank', 'bank_account_id' => $bcaAcc->id, 'opening_balance' => 150000000, 'opening_date' => '2026-11-01']);
        $cashMdr = CashAccount::firstOrCreate(['name' => 'Mandiri Proyek'], ['type' => 'bank', 'bank_account_id' => $mdrAcc->id, 'opening_balance' => 50000000, 'opening_date' => '2026-11-01']);
        CashAccount::firstOrCreate(['name' => 'Kas Tunai Kantor'], ['type' => 'kas_tunai', 'opening_balance' => 5000000, 'opening_date' => '2026-11-01']);

        $outlets = [
            ['KRA-01', 'Store Seafood Muphus Karawang', 'Karawang', 'Jawa Barat', 'Jl. Raya Karawang No. 1', 'baru', 588284000],
            ['BDG-01', 'Store Seafood Muphus Turangga', 'Bandung', 'Jawa Barat', 'Jl. Turangga No. 10', 'baru', 538118500],
            ['KPL-01', 'Store Seafood Muphus Karang Ploso', 'Malang', 'Jawa Timur', 'Jl. Karang Ploso No. 5', 'baru', 514991000],
        ];

        $outletModels = [];
        foreach ($outlets as [$code, $name, $city, $province, $address]) {
            $outletModels[$code] = Outlet::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'city' => $city, 'province' => $province, 'address' => $address, 'client_id' => $client->id, 'status' => 'aktif', 'outlet_type' => 'cabang', 'created_by' => $admin->id],
            );
        }

        $vendorSubkon = Vendor::firstOrCreate(['name' => 'CV Sherly Interior'], ['type' => 'subkontraktor', 'pic_name' => 'Sherly I', 'phone' => '081300000001']);
        $vendorHpl = Vendor::firstOrCreate(['name' => 'M Hanif Furniture'], ['type' => 'hpl', 'pic_name' => 'M Hanif', 'phone' => '081300000002']);
        $vendorZink = Vendor::firstOrCreate(['name' => 'Suparman Zink'], ['type' => 'supplier', 'pic_name' => 'Suparman', 'phone' => '081300000003']);

        $projectsData = [
            ['KRA-01', 'baru', 'Pembangunan Store Baru Karawang', 'KRA-01', 588284000, 65.5],
            ['BDG-01', 'baru', 'Pembangunan Store Baru Bandung', 'BDG-01', 538118500, 51.9],
            ['KPL-01', 'baru', 'Pembangunan Store Baru Karang Ploso', 'KPL-01', 514991000, 46.2],
            ['KRA-01', 'renovasi', 'Renovasi Dapur Store Karawang', 'KRA-01', 45000000, 40.0],
            ['BDG-01', 'pengadaan', 'Pengadaan Peralatan Store Bandung', 'BDG-01', 32000000, 0.0],
        ];

        $categories = [
            ['A', 'PEKERJAAN PERSIAPAN'],
            ['B', 'AIR & SANITASI'],
            ['C', 'BANGUNAN OUTLET'],
            ['D', 'PERLENGKAPAN OUTLET'],
            ['E', 'LISTRIK'],
            ['F', 'PERLENGKAPAN TAMBAHAN'],
            ['G', 'PERLENGKAPAN BANNER'],
        ];

        $mapGroup = ['A' => 'persiapan', 'B' => 'air', 'C' => 'bangunan', 'D' => 'perlengkapan', 'E' => 'listrik', 'F' => 'tambahan', 'G' => 'banner'];

        foreach ($projectsData as $i => [$outletCode, $type, $title, $prefix, $total, $progress]) {
            $project = Project::firstOrCreate(
                ['code' => sprintf('%s-%03d', $prefix, $i + 1)],
                [
                    'outlet_id' => $outletModels[$outletCode]->id,
                    'procurement_type' => $type,
                    'title' => $title,
                    'client_id' => $client->id,
                    'city' => $outletModels[$outletCode]->city,
                    'province' => $outletModels[$outletCode]->province,
                    'start_date' => '2026-11-01',
                    'end_date' => '2026-12-31',
                    'rab_total' => $type === 'pengadaan' ? 0 : $total,
                    'hpp_total' => $type === 'pengadaan' ? 25000000 : 0,
                    'fee_percent' => 3,
                    'margin_percent' => 3,
                    'status' => 'aktif',
                    'created_by' => $admin->id,
                ],
            );

            if ($type === 'baru' || $type === 'renovasi') {
                $version = RabVersion::firstOrCreate(
                    ['project_id' => $project->id, 'kind' => 'rab', 'version' => 1],
                    ['is_approved' => true, 'approved_by' => $direktur->id, 'total_value' => $total, 'fee_percent' => 3],
                );

                if ($version->categories()->count() === 0) {
                    $shares = [9.4, 7.0, 53.6, 17.8, 5.4, 6.0, 0.8];
                    foreach ($categories as $idx => [$code, $name]) {
                        $cat = RabCategory::create(['rab_version_id' => $version->id, 'code' => $code, 'name' => $name, 'sort' => $idx]);
                        $catBudget = round($total * $shares[$idx] / 100, 2);
                        $itemCount = 2;
                        $perItem = round($catBudget / $itemCount, 2);
                        for ($j = 1; $j <= $itemCount; $j++) {
                            RabItem::create([
                                'rab_category_id' => $cat->id,
                                'no' => $j.'.0',
                                'name' => $name.' item '.$j,
                                'spec' => '-',
                                'volume' => 1,
                                'unit' => 'paket',
                                'unit_price' => $perItem,
                                'total_price' => $perItem,
                                'weight_percent' => round($perItem / $total * 100, 4),
                                'sort' => $j,
                            ]);
                        }
                    }
                }

                if ($project->budgetItems()->count() === 0) {
                    foreach ($version->categories()->with('items')->get() as $cat) {
                        foreach ($cat->items as $item) {
                            BudgetItem::create([
                                'project_id' => $project->id,
                                'rab_item_id' => $item->id,
                                'code' => $cat->code.'.'.$item->no,
                                'name' => $item->name,
                                'category_group' => 'langsung',
                                'sub_group' => match ($cat->code) {
                                    'B' => 'bahan',
                                    'C' => 'subkon',
                                    'E' => 'bahan',
                                    default => 'bahan',
                                },
                                'budget_amount' => $item->total_price,
                                'sort' => $item->sort,
                            ]);
                        }
                    }
                }

                if ($type === 'baru' && $project->contracts()->count() === 0) {
                    $contract = Contract::create([
                        'project_id' => $project->id,
                        'vendor_id' => $vendorSubkon->id,
                        'kind' => 'vendor',
                        'title' => 'Subkontraktor Bangunan Outlet',
                        'total_value' => 295718080,
                        'fee_percent' => 3,
                        'status' => 'aktif',
                        'approved_at' => '2026-11-20',
                    ]);
                    foreach ([[1, 'DP 50%', 50], [2, 'Termin 2 30%', 30], [3, 'Termin 3 15%', 15], [4, 'Pelunasan 5%', 5]] as [$seq, $nm, $pct]) {
                        ContractTerm::create(['contract_id' => $contract->id, 'sequence' => $seq, 'name' => $nm, 'percent' => $pct, 'amount' => round(295718080 * $pct / 100, 2)]);
                    }
                }
            } else {
                if ($project->hppItems()->count() === 0) {
                    foreach ([['Kompor Gas Industri', 2, 'unit', 5500000], ['Meja Kerja Stainless', 4, 'unit', 3500000]] as $k => [$nm, $q, $u, $c]) {
                        HppItem::create(['project_id' => $project->id, 'no' => ($k + 1).'.0', 'name' => $nm, 'qty' => $q, 'unit' => $u, 'unit_cost' => $c, 'total_cost' => $q * $c, 'vendor_id' => $vendorHpl->id, 'sort' => $k + 1]);
                    }
                }
            }
        }

        $katMat = Category::where('code', 'OUT-MAT')->first();
        $katSub = Category::where('code', 'OUT-SUB')->first();
        $katIn = Category::where('code', 'IN-PROJ')->first();
        $katUpah = Category::where('code', 'OUT-UPH')->first();
        $katTrn = Category::where('code', 'OUT-TRN')->first();

        $firstProject = Project::where('procurement_type', 'baru')->first();

        $transactions = [
            [$firstProject?->id, $cashBca->id, '2026-11-30', 'masuk', $katIn?->id, 250000000, 'DP RAB untuk Outlet Karawang - ASR', 'IN-001'],
            [$firstProject?->id, $cashBca->id, '2026-12-04', 'masuk', $katIn?->id, 44142000, 'Kekurangan DP RAB Karawang - ASR', 'IN-002'],
            [$firstProject?->id, $cashMdr->id, '2026-12-01', 'keluar', $katSub?->id, 147859040, 'DP Subkontraktor Outlet Karawang - Sherly I', 'OUT-001'],
            [$firstProject?->id, $cashBca->id, '2026-12-12', 'keluar', $katSub?->id, 50000000, 'Termin 2 Subkontraktor Karawang', 'OUT-002'],
            [$firstProject?->id, $cashBca->id, '2026-12-03', 'keluar', $katMat?->id, 20825500, 'Pembelian Material Karawang - Duta M', 'OUT-003'],
            [$firstProject?->id, $cashBca->id, '2026-12-05', 'keluar', $katUpah?->id, 2250000, 'DP Gaji Tukang Karawang - Adit', 'OUT-004'],
            [$firstProject?->id, $cashBca->id, '2026-12-05', 'keluar', $katTrn?->id, 330000, 'Tiket Bus Tukang Instalasi Karawang', 'OUT-005'],
            [$firstProject?->id, $cashBca->id, '2026-12-15', 'keluar', $katMat?->id, 2500, 'Biaya Transfer Bank', 'OUT-006'],
        ];

        foreach ($transactions as [$pid, $cid, $date, $type, $catId, $amount, $desc, $ref]) {
            if (! $pid) {
                continue;
            }
            Transaction::firstOrCreate(
                ['reference_no' => $ref],
                [
                    'project_id' => $pid,
                    'cash_account_id' => $cid,
                    'date' => $date,
                    'type' => $type,
                    'category_id' => $catId,
                    'amount' => $amount,
                    'description' => $desc,
                    'receipt_path' => null,
                    'is_small_expense' => $amount <= 50000,
                    'created_by' => $admin->id,
                ],
            );
        }
    }
}
