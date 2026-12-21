<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Invoice {{ $invoice->number }}</title>
<style>
body{font-family:DejaVu Sans,sans-serif;color:#0f172a;margin:28px;font-size:12px}
table{width:100%;border-collapse:collapse;font-size:12px}
th,td{border:1px solid #cbd5e1;padding:5px 7px;text-align:left}
th{background:#f1f5f9} .r{text-align:right} .c{text-align:center}
h1{font-size:18px;margin:0} .muted{color:#64748b;font-size:11px}
</style></head><body>
<table style="border:none;margin-bottom:16px"><tr>
<td style="border:none"><h1>PT. MULTIVERSE SUPERIOR CONSTRUCTION</h1><p class="muted">Jl. Raya Deandles No.122, Kepoh, Panyuran, Kec. Palang, Tuban</p></td>
<td style="border:none" class="r"><h2 style="margin:0">INVOICE</h2><p style="margin:2px 0">{{ $invoice->number }}</p></td>
</tr></table>
<table style="border:none"><tr>
<td style="border:none;width:50%"><strong>Kepada:</strong><br>{{ $invoice->client?->name }}<br>{{ $invoice->client?->pic_name }}<br>{{ $invoice->client?->address }}<br>{{ $invoice->client?->phone }}</td>
<td style="border:none" class="r"><strong>Proyek:</strong> {{ $invoice->project?->title }}<br><strong>Lokasi:</strong> {{ $invoice->project?->outlet?->name }}<br><strong>Tanggal:</strong> {{ $invoice->issue_date?->format('d/m/Y') }}<br><strong>Jatuh Tempo:</strong> {{ $invoice->due_date?->format('d/m/Y') }}</td>
</tr></table>
<br>
<table><thead><tr><th>No</th><th>Uraian</th><th class="r">Volume</th><th>Satuan</th><th class="r">Harga</th><th class="r">Total</th></tr></thead>
<tbody>
@foreach($invoice->items as $i => $it)
<tr><td class="c">{{ $i+1 }}</td><td>{{ $it->name }}</td><td class="r">{{ $it->volume }}</td><td>{{ $it->unit }}</td><td class="r">{{ number_format((float) $it->unit_price, 0, ',', '.') }}</td><td class="r">{{ number_format((float) $it->total_price, 0, ',', '.') }}</td></tr>
@endforeach
</tbody></table>
<table style="border:none;margin-top:10px"><tr><td style="border:none;width:60%"></td><td style="border:none">
<table><tr><td>Subtotal</td><td class="r">Rp {{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</td></tr>
<tr><td>Dibayar</td><td class="r">Rp {{ number_format((float) $invoice->paid_amount, 0, ',', '.') }}</td></tr>
<tr><th>Sisa</th><th class="r">Rp {{ number_format((float) $invoice->subtotal - (float) $invoice->paid_amount, 0, ',', '.') }}</th></tr></table>
</td></tr></table>
<p class="muted">Tipe: {{ $invoice->invoice_type }} @if($invoice->percent) · {{ $invoice->percent }}% @endif · Status: {{ $invoice->status }} @if($invoice->notes) · {{ $invoice->notes }} @endif</p>
</body></html>
