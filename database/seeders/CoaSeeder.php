<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AccountingPeriod;
use App\Models\Category;
use App\Models\ChartOfAccount;
use App\Models\Tax;
use Illuminate\Database\Seeder;

class CoaSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['1000', 'ASET', 'aset', 'debit', true, null],
            ['1100', 'Kas dan Bank', 'aset', 'debit', true, '1000'],
            ['1110', 'Kas Tunai', 'aset', 'debit', false, '1100'],
            ['1120', 'Bank', 'aset', 'debit', false, '1100'],
            ['1200', 'Piutang Usaha', 'aset', 'debit', false, '1000'],
            ['1300', 'Persediaan Material', 'aset', 'debit', false, '1000'],
            ['1400', 'Uang Muka', 'aset', 'debit', false, '1000'],
            ['1500', 'Aset Tetap', 'aset', 'debit', true, '1000'],
            ['1510', 'Peralatan & Mesin', 'aset', 'debit', false, '1500'],
            ['1520', 'Kendaraan', 'aset', 'debit', false, '1500'],
            ['1590', 'Akumulasi Penyusutan', 'aset', 'kredit', false, '1500'],
            ['2000', 'KEWAJIBAN', 'kewajiban', 'kredit', true, null],
            ['2100', 'Hutang Usaha', 'kewajiban', 'kredit', false, '2000'],
            ['2200', 'Uang Muka Klien', 'kewajiban', 'kredit', false, '2000'],
            ['2300', 'Hutang Pajak', 'kewajiban', 'kredit', false, '2000'],
            ['2400', 'Hutang Bank', 'kewajiban', 'kredit', false, '2000'],
            ['3000', 'EKUITAS', 'ekuitas', 'kredit', true, null],
            ['3100', 'Modal Disetor', 'ekuitas', 'kredit', false, '3000'],
            ['3200', 'Laba Ditahan', 'ekuitas', 'kredit', false, '3000'],
            ['4000', 'PENDAPATAN', 'pendapatan', 'kredit', true, null],
            ['4100', 'Pendapatan Proyek', 'pendapatan', 'kredit', false, '4000'],
            ['4200', 'Pendapatan Pengadaan', 'pendapatan', 'kredit', false, '4000'],
            ['5000', 'HARGA POKOK PENJUALAN', 'hpp', 'debit', true, null],
            ['5100', 'HPP Material', 'hpp', 'debit', false, '5000'],
            ['5200', 'HPP Upah', 'hpp', 'debit', false, '5000'],
            ['5300', 'HPP Alat', 'hpp', 'debit', false, '5000'],
            ['5400', 'HPP Subkon', 'hpp', 'debit', false, '5000'],
            ['6000', 'BEBAN USAHA', 'beban', 'debit', true, null],
            ['6100', 'Beban Gaji & Upah', 'beban', 'debit', false, '6000'],
            ['6200', 'Beban Material & Perlengkapan', 'beban', 'debit', false, '6000'],
            ['6300', 'Beban Sewa Alat', 'beban', 'debit', false, '6000'],
            ['6400', 'Beban Subkontraktor', 'beban', 'debit', false, '6000'],
            ['6500', 'Beban Transportasi', 'beban', 'debit', false, '6000'],
            ['6600', 'Beban Overhead Kantor', 'beban', 'debit', false, '6000'],
            ['6700', 'Beban Penyusutan', 'beban', 'debit', false, '6000'],
            ['6800', 'Beban Lain-lain', 'beban', 'debit', false, '6000'],
            ['7000', 'PENDAPATAN LAIN-LAIN', 'pendapatan_lain', 'kredit', true, null],
            ['7100', 'Laba Penjualan Aset', 'pendapatan_lain', 'kredit', false, '7000'],
            ['8000', 'BEBAN LAIN-LAIN', 'beban_lain', 'debit', true, null],
            ['8100', 'Beban Administrasi Bank', 'beban_lain', 'debit', false, '8000'],
        ];

        $ids = [];
        foreach ($accounts as [$code, $name, $type, $normal, $header, $parentCode]) {
            $account = ChartOfAccount::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => $type, 'normal_balance' => $normal, 'is_header' => $header, 'is_active' => true],
            );
            $ids[$code] = $account->id;
            if ($parentCode) {
                $account->update(['parent_id' => $ids[$parentCode]]);
            }
        }

        Tax::firstOrCreate(['code' => 'PPN-OUT'], ['name' => 'PPN Keluaran 11%', 'rate_percent' => 11, 'type' => 'ppn_keluaran', 'account_id' => $ids['2300']]);
        Tax::firstOrCreate(['code' => 'PPN-IN'], ['name' => 'PPN Masukan 11%', 'rate_percent' => 11, 'type' => 'ppn_masukan', 'account_id' => $ids['2300']]);
        Tax::firstOrCreate(['code' => 'PPh23'], ['name' => 'PPh 23 Jasa 2%', 'rate_percent' => 2, 'type' => 'pph', 'account_id' => $ids['2300']]);

        AccountingPeriod::firstOrCreate(
            ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->endOfMonth()->toDateString()],
            ['name' => now()->translatedFormat('F Y'), 'status' => 'open'],
        );

        $categories = [
            ['IN-PROJ', 'Pemasukan Proyek', 'masuk', null],
            ['IN-DP', 'Uang Muka Klien', 'masuk', null],
            ['OUT-MAT', 'Material', 'keluar', 'bahan'],
            ['OUT-UPH', 'Gaji Tukang', 'keluar', 'upah'],
            ['OUT-ALT', 'Sewa Kendaraan & Alat', 'keluar', 'alat'],
            ['OUT-SUB', 'Subkontraktor', 'keluar', 'subkon'],
            ['OUT-HPL', 'Meja HPL & Lesehan', 'keluar', 'subkon'],
            ['OUT-ZNK', 'Doubel Zink', 'keluar', 'bahan'],
            ['OUT-NON', 'Neon Box', 'keluar', 'bahan'],
            ['OUT-BAN', 'Banner', 'keluar', 'bahan'],
            ['OUT-COH', 'COH / Kas Kecil', 'keluar', 'overhead'],
            ['OUT-TRN', 'Transportasi & Tiket', 'keluar', 'overhead'],
            ['OUT-BNK', 'Biaya Bank', 'keluar', 'overhead'],
            ['OUT-OVH', 'Overhead Kantor', 'keluar', 'overhead'],
            ['OUT-LAIN', 'Lain-lain', 'keluar', 'overhead'],
        ];

        foreach ($categories as [$code, $name, $type, $group]) {
            Category::firstOrCreate(['code' => $code, 'type' => $type], ['name' => $name, 'cost_group' => $group, 'is_active' => true]);
        }
    }
}
