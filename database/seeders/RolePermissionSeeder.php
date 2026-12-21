<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.global' => 'Lihat dashboard global',
            'outlet.view' => 'Lihat daftar outlet',
            'outlet.manage' => 'Kelola outlet',
            'project.view' => 'Lihat proyek',
            'project.manage' => 'Kelola proyek',
            'master.manage' => 'Kelola klien, vendor, kategori',
            'bank.manage' => 'Kelola master bank & rekening',
            'cashaccount.manage' => 'Kelola akun kas/bank',
            'finance.view' => 'Lihat detail transaksi kas',
            'finance.manage' => 'Kelola transaksi kas',
            'finance.transfer' => 'Transfer antar akun',
            'bank.reconcile' => 'Rekonsiliasi bank',
            'rab.view' => 'Lihat RAB/HPP',
            'rab.manage' => 'Buat/edit RAB/HPP',
            'rab.approve' => 'Approve/finalisasi RAB',
            'contract.view' => 'Lihat kontrak & termin',
            'contract.manage' => 'Buat/edit kontrak',
            'progress.manage' => 'Input progres & timeline',
            'checklist.manage' => 'Isi checklist & evaluasi',
            'checklist.view' => 'Lihat checklist',
            'template.manage' => 'Kelola template SPK/BAST',
            'spk.issue' => 'Terbitkan SPK/BAST',
            'spk.sign' => 'Tanda tangan SPK/BAST (MSC)',
            'spk.view' => 'Lihat SPK/BAST',
            'invoice.manage' => 'Buat/kirim invoice',
            'invoice.approve' => 'Approve/batalkan invoice',
            'invoice.view' => 'Lihat & cetak invoice',
            'payment.record' => 'Catat pembayaran',
            'finance.view_margin' => 'Lihat margin/laba-rugi/fee',
            'report.view' => 'Lihat laporan & export',
            'audit.view' => 'Lihat audit trail',
            'user.manage' => 'Kelola user & role',
            'accounting.coa.manage' => 'Kelola COA',
            'accounting.journal.post' => 'Buat & posting jurnal',
            'accounting.period.close' => 'Tutup/buka periode',
            'accounting.report.view' => 'Lihat laporan akuntansi',
            'accounting.tax.manage' => 'Kelola pajak & aset tetap',
        ];

        foreach ($permissions as $code => $label) {
            Permission::firstOrCreate(['name' => $code, 'guard_name' => 'web']);
        }

        $rolePermissions = [
            'direktur' => array_keys($permissions),
            'manajer' => [
                'dashboard.global', 'outlet.view', 'outlet.manage', 'project.view', 'project.manage', 'master.manage',
                'bank.manage', 'cashaccount.manage', 'finance.view', 'finance.manage', 'finance.transfer',
                'bank.reconcile', 'rab.view', 'rab.manage', 'contract.view', 'contract.manage', 'progress.manage',
                'checklist.manage', 'checklist.view', 'template.manage', 'spk.issue', 'spk.view', 'invoice.manage',
                'invoice.view', 'payment.record', 'finance.view_margin', 'report.view', 'audit.view', 'user.manage',
                'accounting.report.view',
            ],
            'akuntan' => [
                'dashboard.global', 'outlet.view', 'project.view', 'finance.view', 'finance.manage', 'finance.transfer',
                'bank.reconcile', 'rab.view', 'contract.view', 'spk.view', 'invoice.manage', 'invoice.view',
                'payment.record', 'finance.view_margin', 'report.view', 'accounting.coa.manage',
                'accounting.journal.post', 'accounting.period.close', 'accounting.report.view', 'accounting.tax.manage',
            ],
            'spv' => [
                'outlet.view', 'project.view', 'rab.view', 'contract.view', 'progress.manage', 'checklist.manage',
                'checklist.view', 'finance.view',
            ],
            'admin' => [
                'dashboard.global', 'outlet.view', 'outlet.manage', 'project.view', 'project.manage', 'master.manage',
                'finance.view', 'finance.manage', 'finance.transfer', 'bank.reconcile', 'rab.view', 'contract.view',
                'contract.manage', 'progress.manage', 'checklist.manage', 'checklist.view', 'spk.issue', 'spk.view',
                'invoice.manage', 'invoice.view', 'payment.record', 'report.view', 'user.manage',
            ],
            'customer' => [
                'outlet.view', 'project.view', 'rab.view', 'invoice.view', 'checklist.view', 'spk.view',
            ],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }
    }
}
