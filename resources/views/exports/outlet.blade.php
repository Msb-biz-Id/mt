<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $outlet->name }} — Ringkasan Outlet</title>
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
<h1>{{ $outlet->name }}</h1>
<p style="font-size:12px;color:#475569">{{ $outlet->code }} · {{ $outlet->address }}, {{ $outlet->city }}, {{ $outlet->province }} · {{ $outlet->phone }} · Manajer: {{ $outlet->manager_name }}</p>
<h2>Proyek ({{ $outlet->projects->count() }})</h2>
<table>
<thead><tr><th>Kode</th><th>Judul</th><th>Jenis</th><th>Status</th><th class="r">Nilai</th><th class="r">Invoice</th></tr></thead>
<tbody>
@foreach($outlet->projects as $p)
<tr><td>{{ $p->code }}</td><td>{{ $p->title }}</td><td>{{ $p->procurement_type }}</td><td>{{ $p->status }}</td><td class="r">{{ number_format((float) ($p->rab_total ?: $p->hpp_total), 0, ',', '.') }}</td><td class="r">{{ $p->invoices_count }}</td></tr>
@endforeach
</tbody>
</table>
</body>
</html>
