<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Project;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function projectsCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('report.view'), 403);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kode', 'Proyek', 'Outlet', 'Jenis', 'Nilai Kontrak', 'Kas Masuk', 'Kas Keluar', 'Biaya', 'Proyeksi Laba']);
            Project::query()->with(['outlet:id,name'])
                ->withSum(['transactions as kas_masuk' => fn ($q) => $q->where('type', 'masuk')], 'amount')
                ->withSum(['transactions as kas_keluar' => fn ($q) => $q->where('type', 'keluar')], 'amount')
                ->orderBy('code')->chunk(200, function ($chunk) use ($out) {
                    foreach ($chunk as $p) {
                        $nilai = (float) ($p->rab_total > 0 ? $p->rab_total : $p->hpp_total);
                        $masuk = (float) ($p->kas_masuk ?? 0);
                        $keluar = (float) ($p->kas_keluar ?? 0);
                        fputcsv($out, [$p->code, $p->title, $p->outlet?->name, $p->procurement_type, $nilai, $masuk, $keluar, $keluar, $nilai - $keluar]);
                    }
                });
            fclose($out);
        }, 'rekap-proyek.csv', ['Content-Type' => 'text/csv']);
    }

    public function invoicesCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('invoice.view'), 403);
        if ($request->user()->hasRole('customer')) {
            abort(403);
        }

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No Invoice', 'Proyek', 'Klien', 'Tipe', 'Tanggal', 'Jatuh Tempo', 'Subtotal', 'Dibayar', 'Sisa', 'Status']);
            Invoice::query()->with(['project:id,title', 'client:id,name'])->orderBy('issue_date')->chunk(200, function ($chunk) use ($out) {
                foreach ($chunk as $i) {
                    fputcsv($out, [$i->number, $i->project?->title, $i->client?->name, $i->invoice_type, $i->issue_date?->toDateString(), $i->due_date?->toDateString(), (float) $i->subtotal, (float) $i->paid_amount, (float) $i->subtotal - (float) $i->paid_amount, $i->status]);
                }
            });
            fclose($out);
        }, 'invoices.csv', ['Content-Type' => 'text/csv']);
    }
}
