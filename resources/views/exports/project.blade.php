<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $project->title }} — RAB & Ringkasan</title>
<style>
body{font-family:system-ui,sans-serif;color:#0f172a;margin:32px}
h1{font-size:20px;margin:0} h2{font-size:15px;margin:20px 0 8px}
table{width:100%;border-collapse:collapse;font-size:12px;margin-bottom:12px}
th,td{border:1px solid #cbd5e1;padding:5px 7px;text-align:left}
th{background:#f1f5f9} .r{text-align:right}
@media print{button{display:none}}
</style>
</head>
<body>
<button onclick="window.print()" style="margin-bottom:12px;padding:6px 12px">Cetak / Simpan PDF</button>
<h1>{{ $project->title }}</h1>
<p style="font-size:12px;color:#475569">{{ $project->code }} · {{ $project->outlet?->name }} · {{ $project->city }}, {{ $project->province }} · Klien: {{ $project->client?->name }}</p>
<p style="font-size:12px">Jenis: {{ $project->procurement_type }} · Nilai: Rp {{ number_format((float) ($project->rab_total ?: $project->hpp_total), 0, ',', '.') }}</p>

@foreach($project->rabVersions as $version)
<h2>RAB Versi {{ $version->version }} ({{ $version->is_approved ? 'Approved' : 'Draft' }})</h2>
<table>
<thead><tr><th>Kategori</th><th>Uraian</th><th class="r">Vol</th><th>Satuan</th><th class="r">Harga</th><th class="r">Total</th></tr></thead>
<tbody>
@foreach($version->categories as $cat)
@foreach($cat->items as $item)
<tr><td>{{ $cat->code }}. {{ $cat->name }}</td><td>{{ $item->name }}</td><td class="r">{{ $item->volume }}</td><td>{{ $item->unit }}</td><td class="r">{{ number_format((float) $item->unit_price, 0, ',', '.') }}</td><td class="r">{{ number_format((float) $item->total_price, 0, ',', '.') }}</td></tr>
@endforeach
@endforeach
</tbody>
</table>
@endforeach

@if($project->hppItems->isNotEmpty())
<h2>HPP</h2>
<table>
<thead><tr><th>Uraian</th><th class="r">Qty</th><th>Satuan</th><th class="r">Harga Beli</th><th class="r">Total</th></tr></thead>
<tbody>@foreach($project->hppItems as $item)<tr><td>{{ $item->name }}</td><td class="r">{{ $item->qty }}</td><td>{{ $item->unit }}</td><td class="r">{{ number_format((float) $item->unit_cost, 0, ',', '.') }}</td><td class="r">{{ number_format((float) $item->total_cost, 0, ',', '.') }}</td></tr>@endforeach</tbody>
</table>
@endif

<h2>Invoice ({{ $project->invoices->count() }})</h2>
<table>
<thead><tr><th>No</th><th>Tanggal</th><th>Tipe</th><th class="r">Subtotal</th><th class="r">Dibayar</th><th>Status</th></tr></thead>
<tbody>@foreach($project->invoices as $inv)<tr><td>{{ $inv->number }}</td><td>{{ $inv->issue_date?->format('d/m/Y') }}</td><td>{{ $inv->invoice_type }}</td><td class="r">{{ number_format((float) $inv->subtotal, 0, ',', '.') }}</td><td class="r">{{ number_format((float) $inv->paid_amount, 0, ',', '.') }}</td><td>{{ $inv->status }}</td></tr>@endforeach</tbody>
</table>

<h2>SPK ({{ $project->spks->count() }}) &amp; BAST ({{ $project->basts->count() }})</h2>
<table>
<thead><tr><th>Jenis</th><th>Nomor</th><th>Vendor</th><th>Status</th></tr></thead>
<tbody>
@foreach($project->spks as $s)<tr><td>SPK</td><td>{{ $s->number }}</td><td>{{ $s->vendor?->name }}</td><td>{{ $s->status }}</td></tr>@endforeach
@foreach($project->basts as $b)<tr><td>BAST</td><td>{{ $b->number }}</td><td>{{ $b->vendor?->name }}</td><td>{{ $b->status }}</td></tr>@endforeach
</tbody>
</table>
</body>
</html>
