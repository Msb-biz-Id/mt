# Plan.md — Sistem Manajemen Proyek, Monitoring & Keuangan
**PT. MULTIVERSE SUPERIOR CONSTRUCTION**

| Item | Nilai |
|---|---|
| Stack | **Pure PHP (Laravel 13)** backend + Inertia.js v3 + Vue 3 + TypeScript + Tailwind CSS v4 + reka-ui (shadcn-vue) + chart.js/vue-chartjs + frappe-gantt + @tanstack/vue-table + vee-validate/zod — dibangun di atas skeleton Laravel 13 (`laravel/laravel` ^13.0) dengan konfigurasi Vue/Inertia resmi |
| Database | SQLite (dev) / MySQL 8 (prod) |
| Runtime | PHP 8.4, Node 26, Composer 2.11, Vite 7 (build frontend) |
| Backend language | **PHP saja (pure PHP)** — tidak ada Rust, Go, atau bahasa lain |
| Basis data sumber | 2 Google Spreadsheet (11 sheet) |
| Status | Draft hasil audit — siap direview |

---

## 0. Matriks Modul per Jenis Pengadaan (ringkas)

Basis data tetap **OUTLET**, dengan **3 jenis pengadaan**:

| Jenis Pengadaan | RAB | INVOICE | SPK | BAST | MONITOR PROGRES | TIMELINE | VENDOR/MITRA |
|---|---|---|---|---|---|---|---|
| **PEMBANGUNAN STORE BARU** (`baru`) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **STORE EKSISTING (RENOVASI)** (`renovasi`) | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ |
| **PENGADAAN** (`pengadaan`) | ❌ (pakai **HPP**) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ |

Keterangan:
- **PENGADAAN** memakai **HPP** (Harga Pokok Penjualan / harga beli) sebagai dasar nilai, bukan RAB konstruksi. Modul invoice & vendor/mitra tetap aktif; progres, SPK, BAST, dan timeline tidak dipakai.
- **SPK** (Surat Perintah Kerja) & **BAST** (Berita Acara Serah Terima) **hanya untuk `baru`**. Keduanya diterbitkan dari **template dinamis** yang otomatis menarik data vendor, anggaran/RAB, termin, dan kontrak (lihat bagian 8A).
- **`renovasi`** = store eksisting (nama lama `Perbaikan`, diganti menjadi `renovasi`); tetap punya RAB, Invoice, Monitor Progres, Timeline, Vendor/Mitra.

---

## 1. Tujuan

0. **Basis sistem adalah OUTLET.** Setiap proyek/pengadaan melekat ke satu outlet, dan **pengadaan untuk outlet terbagi 3 jenis: `Baru` (pembangunan store baru), `Renovasi` (store eksisting / perbaikan), dan `Pengadaan` (pembelian barang/jasa untuk outlet)**.
1. Menggantikan 2 spreadsheet operasional menjadi satu sistem terpusat untuk **manajemen proyek konstruksi outlet**, **monitoring progres**, dan **keuangan proyek**.
2. Menghilangkan duplikasi input RAB yang saat ini ada di 4–5 sheet berbeda.
3. Menyediakan angka tunggal (single source of truth) untuk nilai kontrak, realisasi biaya, progress, margin, dan sisa kas per proyek.
4. Menyediakan dokumen yang otomatis dihasilkan dari **template**: **Invoice**, **RAB**, **SPK**, **BAST**, **Termin**, **Checklist Pemeriksaan**, **Laporan Progress** — data vendor, anggaran, dan termin terisi otomatis.
5. Menyediakan **Master Bank** (rekening per bank dan peruntukannya) serta **Manajemen Kas** (akun kas/bank, mutasi, transfer antar akun, saldo per akun, rekonsiliasi) yang terhubung ke transaksi proyek.
6. Menerapkan **RBAC lengkap 6 role**: Direktur, Manajer, **Akuntan (Keuangan)**, SPV, Admin, Customer.

---

## 2. Audit Spreadsheet

### 2.1 Inventaris

**Spreadsheet 1** — `1lnyue8pc3ynYy0sku8IYJkrMvPl2HeLJ`

| Sheet | Isi | Baris data | Catatan |
|---|---|---|---|
| INVOICE | 1 invoice (INV-00086, 12/12/2026) untuk PT Anugerah Semesta Raya, Termin 2 (30%), proyek Store Muphus Karawang | 42 | Format cetak; subtotal 592.484.000; DP 50% 296.242.000; Termin 2 177.745.200 |
| RAB ALL | RAB Karawang 7 kategori (A–G) + kolom ANGGARAN, CHECKLIST, REALISASI, SELISIH | 132 | Total 592.484.000 + FEE 10% MSC 59.248.400; realisasi baru terisi di kategori G (5.712.000) |
| VENDOR | RAB versi vendor/subkontraktor (A–C) + skema termin vendor | 78 | Total 304.864.000; FEE 3% MSC 9.145.920; diserahkan 295.718.080; termin 50/30/15/5 |
| FABRIKASI | RAB fabrikasi (B–G) + kolom REALISASI (kosong) | 96 | Total 230.030.000 |
| HPL | RAB meja HPL & lesehan + harga vendor + termin 50/30/15/5 | 43 | Harga RAB 53.390.000 vs vendor 51.500.000 (selisih 1.890.000) |
| keuangan | Buku kas Karawang, 9 blok ledger (Pemasukan, Meja HPL, Subkontraktor, Doubel Zink, Material, Gaji Tukang, Sewa Kendaraan, Neon Box, COH) + rekap bulanan Nov–Des 2026 | 79 | Pemasukan 472.132.200; pengeluaran 463.611.382; sisa 8.520.818; margin 3% 9.145.920 |

**Spreadsheet 2** — `1KAI0OvTs38HHuLuApuDQUUjSYeIZB_-R3h_4k6s31Yk`

| Sheet | Isi | Baris data | Catatan |
|---|---|---|---|
| BANDUNG | RAB Store Muphus Turangga Bandung + bobot % + input progres | 142 | Total 538.118.500; progres 51,88%; rekap progres per kategori (baris 132–142) |
| KARAWANG | RAB Store Muphus Karawang + bobot % + input progres | 113 | Total 588.284.000; progres 65,50% |
| KARANG PLOSO | RAB Store Muphus Karang Ploso + bobot % + input progres | 115 | Total 514.991.000; progres 46,18% |
| EVALUASI BANDUNG | Header `NO / ASPEK / KENDALA` | 1 (kosong) | Belum diisi |
| CHECKLIST | Checklist pemeriksaan hasil pekerjaan Bandung (Sesuai / Perlu Perbaikan / Catatan) + tanda tangan | 123 | Semua checkbox masih `False` |

### 2.2 Outlet, jenis pengadaan, & referensi yang teridentifikasi

**Hierarki dasar: OUTLET → (Baru | Renovasi | Pengadaan) → RAB/HPP / Kontrak / Progres / Keuangan / Invoice / SPK / BAST.**

| Outlet | Lokasi | Jenis pengadaan | Nilai RAB (sheet2) | Progres | Catatan |
|---|---|---|---|---|---|
| Store Seafood Muphus Karawang | Karawang, Jawa Barat | **Baru** (pembangunan) | 588.284.000 (sheet2) / 592.484.000 (RAB ALL & Invoice) | 65,50% | Nilai di keuangan/subkontraktor dihitung dari RAB VENDOR |
| Store Seafood Muphus Turangga | Bandung, Jawa Barat | **Baru** (pembangunan) | 538.118.500 | 51,88% | Ada checklist pemeriksaan |
| Store Seafood Muphus Karang Ploso | Malang, Jawa Timur | **Baru** (pembangunan) | 514.991.000 | 46,18% | Margin 5% |
| Outlet Babat / GFI | — | Perlu konfirmasi (Baru / Renovasi / Pengadaan) | — | — | Disebut sekilas di transaksi keuangan (cutting stiker, material stok) — belum ada RAB |

- Klien: **PT Anugerah Semesta Raya (ASR)**, PR `063/ASR/PP/XI/2026`, PIC `BASHOFI`.
- Pelaksana: **PT Multiverse Superior Construction (MSC)**.
- Data saat ini **semua bertipe `Baru`** (3 outlet). Tipe **`Renovasi`** dan **`Pengadaan`** belum ada contoh datanya di spreadsheet, jadi struktur & alur diturunkan dari matriks modul (bagian 0): RAB/HPP + progres + keuangan + invoice + vendor.

**Perbedaan aturan yang perlu ditopang sistem:**

| Aspek | `Baru` | `Renovasi` | `Pengadaan` |
|---|---|---|---|
| Objek | Outlet belum ada → dibangun dari nol | Outlet eksisting → sebagian pekerjaan/area | Pembelian barang/jasa (HPP) untuk outlet |
| Cakupan RAB | Lengkap A–G (persiapan, air & sanitasi, bangunan, perlengkapan, listrik, tambahan, banner) | Hanya kategori/area yang diperbaiki (mis. `C`, `E`, `F`, `G`); item di luar cakupan dihapus | **Tidak ada RAB** → pakai **HPP** (item barang/jasa, qty, harga beli, vendor) |
| Nama proyek | "Pembangunan Store Baru …" | "Renovasi Outlet …" | "Pengadaan …" |
| SPK & BAST | ✅ Terbit dari template dinamis | ❌ | ❌ |
| Monitor Progres & Timeline | ✅ Per item & kategori A–G | ✅ Per item | ❌ |
| Approval & termin | RAB final → DP 50% → Termin 2 → Termin 3 → Pelunasan | Mengikuti kontrak renovasi (periode/termin fleksibel) | Sesuai PO/kontrak pengadaan |
| Checklist | Checklist pekerjaan lengkap (I–V, termasuk serah terima) | Versi ringkas sesuai pekerjaan renovasi | ❌ |
| Vendor/Mitra | ✅ | ✅ | ✅ |
| Invoice | ✅ | ✅ | ✅ |
| Outlet | Membuat/menautkan `outlets` baru (status: dibangun) | Menautkan `outlets` yang sudah ada + area/lokasi | Menautkan `outlets` yang sudah ada |

### 2.3 Temuan & masalah utama

| # | Temuan | Bukti | Dampak | Rekomendasi di sistem |
|---|---|---|---|---|
| A1 | **Nilai total RAB Karawang tidak konsisten** | RAB ALL & INVOICE 592.484.000; sheet KARAWANG 588.284.000; selisih 4.200.000 di kategori F (35.690.000 vs 31.490.000) | Invoice vs progres beda dasar | Satu tabel `rab_items` per proyek + versi/revisi; invoice ambil dari versi RAB yang di-approve |
| A2 | **RAB disalin ke 5 sheet** (RAB ALL, VENDOR, FABRIKASI, HPL, 3 RAB proyek) | 7 kategori sama diulang, angka beda-beda | Data drift, edit manual | Satu master RAB; VENDOR/FABRIKASI/HPL menjadi sub-kontrak yang menunjuk item RAB, bukan salinan |
| A3 | **Skema termin tidak seragam** | Invoice pelanggan 50/30/20 (RAB ALL) vs VENDOR/HPL 50/30/15/5 | Salah hitung tagihan | Tabel `payment_terms` (owner/pola persentase) yang bisa dipilih per kontrak |
| A4 | **Persentase fee/margin berbeda & tidak terdokumentasi** | RAB ALL FEE 10% MSC; VENDOR FEE 3%; keuangan margin 3% (Karawang, Bandung) & 5% (Karang Ploso) | Margin salah hitung | Field `fee_percent` per proyek + `fee_terms` per kontrak; default 3% / 5% |
| A5 | **Buku kas hanya untuk Karawang, tercampur biaya proyek lain** | Sheet `keuangan` berjudul "KARAWANG" tetapi ada tiket kereta ke Bandung, penginapan Bandung, cutting stiker 3 outlet | Realisasi per proyek tidak akurat | `transactions.project_id` wajib; alokasi multi-proyek lewat `transaction_allocations` |
| A6 | **9 blok ledger manual berdampingan** | Kolom B–G, I–N, O–T, … BF–BI | Rapuh, sulit rekap | Satu tabel `transactions` + `categories`; rekap otomatis |
| A7 | **Kategori pengeluaran free-text** | "Pembelian Material untuk Outlet Baru Karawang - susan beatri…", typo "KONTRAKTOR" | Tidak bisa filter/agregasi | Master kategori (Pemasukan, Meja HPL & Lesehan, Subkontraktor, Doubel Zink, Material, Gaji Tukang, Sewa Kendaraan, Neon Box, COH, Lain-lain) + tag |
| A8 | **Saldo berjalan & total pengeluaran salah** | Rekap `TOTAL PENGELUARAN` total = 0; `TOTAL KESELURUHAN` Karang Ploso = 1; angka `BB` = 0 | Laporan tidak bisa dipercaya | Saldo dan total dihitung sistem (query), tidak disimpan manual |
| A9 | **Progress di-input manual 0–1 tanpa validasi** | Kolom INPUT DATA; bobot % dihitung dari jumlah item | Bisa > 100% atau negatif | Validasi 0–100, bobot dihitung dari `nilai_item / total_rab`; progress = Σ(bobot × progress item) |
| A10 | **Checklist semua False & tidak ada tanggal pemeriksaan** | Sheet CHECKLIST (Sesuai / Perlu Perbaikan) | Tidak ada jejak audit/QA | Tabel `checklist_items` per proyek + riwayat inspeksi (tanggal, pemeriksa, foto, catatan) |
| A11 | **Evaluasi Bandung kosong** | Hanya header | — | Modul `project_issues` (Kendala/Evaluasi: aspek, kendala, dampak, PIC, status, due date) |
| A12 | **Judul & label copy-paste salah** | Semua RAB berjudul "PEMBANGUNAN OUTLET SEMARANG"; nomor item berlubang (5, 6 hilang / 8, 9 dobel); "EXHAUSH", "KONTRAKTOR" | Kualitas dokumen | Generate judul dari data proyek; nomor urut per kategori otomatis |
| A13 | **Invoice tunggal, tanpa nomor otomatis & tanpa status bayar** | INV-00086, due date = tanggal terbit; DP 50% terlihat dibayar sebagian (118.496.800) | Piutang tidak terpantau | Tabel `invoices`, `invoice_items`, `invoice_payments`, nomor `INV-000xx` otomatis, status Draft/Terkirim/DP/Termin 2/Lunas/Overdue |
| A14 | **Tidak ada master vendor / kontraktor** | "Sherly I", "M Hanif", "Adit", "Suparman", "Duta M", "Vandra" hanya di teks kategori | Subkontraktor tidak terlacak per termin | Tabel `vendors` + `contracts` (nilai, termin, pembayaran) |
| A15 | **Tidak ada user & hak akses** | Spreadsheet dibagi link | Risiko data keuangan terbuka | Auth Laravel + **RBAC lengkap 6 role: Direktur, Manajer, Akuntan, SPV, Admin, Customer** (lihat bagian 6) + Policy per proyek |
| A16 | **Format tanggal campur & Nota kosong** | Teks "29/10/2026", datetime, dll.; kolom Nota kosong | Sulit sort/audit | Kolom `date`, `reference_no`, upload bukti nota (path/file) |
| A17 | **Tidak ada Master Bank & Manajemen Kas** | Semua transaksi hanya mencatat "Biaya Transfer Bank" tanpa tahu dari rekening mana; tidak ada saldo per rekening, tidak ada mutasi antar akun, tidak ada rekonsiliasi | Kas tidak terkontrol, transfer antar rekening tak terlacak, saldo per bank tidak diketahui | **Master Bank** + **Akun Kas/Bank** (`cash_accounts`) + `transactions.cash_account_id`, transfer antar akun, saldo per akun otomatis, rekonsiliasi bank (lihat bagian 5 & 8) |
| A18 | **Tidak ada SPK, BAST, Timeline, & template dokumen** | Spreadsheet hanya RAB/Invoice/keuangan/progres; SPK & BAST belum ada; timeline tidak tercatat | Vendor bekerja tanpa SPK tertulis, serah terima tanpa BAST, jadwal tidak terpantau | Modul **SPK & BAST** berbasis **template dinamis** (data vendor, anggaran, termin, item RAB otomatis), modul **Timeline** (milestone + Gantt), hanya untuk `Baru` sesuai matriks (bagian 0 & 8A) |

---

## 3. Ruang Lingkup Modul

1. **Master Data** — **Outlet** (inti), Jenis Pengadaan (`Baru` / `Renovasi` / `Pengadaan`), Klien, Vendor/Mitra, Kategori Biaya, Pekerjaan (item RAB / HPP), User & Role.
2. **RAB / HPP / Kontrak** — RAB versi pelanggan (`Baru`/`Renovasi`), **HPP** (`Pengadaan`), sub-kontrak (Vendor, Fabrikasi, HPL), item, bobot, fee/margin, termin pembayaran.
3. **Monitoring Progres** — Input progres per item / per kategori (bobot × progres), rekap per kategori, dashboard proyek, tren waktu (hanya `Baru` & `Renovasi`).
4. **Timeline** — Milestone & jadwal proyek (Gantt sederhana), perbandingan rencana vs realisasi, keterlambatan (hanya `Baru` & `Renovasi`).
5. **Keuangan Proyek** — Buku kas per proyek (pemasukan/pengeluaran, kategori, saldo berjalan), rekap bulanan, margin, sisa kas, vendor/mitra payment tracking, biaya multi-proyek.
6. **Master Bank & Manajemen Kas** — Master Bank (bank + rekening peruntukan), Akun Kas/Bank (kas tunai, rekening bank, e-wallet), saldo awal, mutasi, **transfer antar akun**, saldo per akun otomatis, laporan kas per bank / per akun / konsolidasi, rekonsiliasi bank.
7. **Invoice & Termin** — Invoice pelanggan dari RAB/HPP, termin (DP/Termin 2/3/4), pembayaran, status, cetak PDF.
8. **SPK & BAST (Template Dinamis)** — Terbitkan **SPK** (Surat Perintah Kerja) dan **BAST** (Berita Acara Serah Terima) dari **template yang bisa dipilih/dikelola**; isi dokumen otomatis terisi dari data vendor/mitra, nilai anggaran/RAB, termin, tanggal, PIC, dan item pekerjaan. Hanya `Baru`.
9. **Vendor / Mitra** — Master vendor/mitra (subkontraktor, supplier, fabricator, HPL, banner, tenaga), kontrak/SPK, termin, pembayaran, riwayat proyek.
10. **QA / Checklist & Evaluasi** — Checklist pemeriksaan per proyek, kendala/evaluasi, foto.
11. **Pengendalian Biaya (Cost Control)** — **Pusat kendali biaya realtime** per proyek/outlet: anggaran (RAB/HPP) vs komitmen vs realisasi vs sisa; total kuantitas material yang sudah dibeli per material; biaya langsung (bahan, upah, alat, subkon) + overhead; deteksi overbudget & warning; proyeksi laba/rugi berjalan (bukan menunggu proyek selesai). Lihat bagian 3A.
12. **Utang (AP) & Piutang (AR)** — Posisi **hutang ke supplier/vendor** per invoice/tagihan (nominal, jatuh tempo, status bayar, aging), **piutang ke pemberi kerja/klien** per invoice/termin (nominal, jatuh tempo, status bayar, aging), **uang muka/DP** yang belum terpakai, serta **pengendalian saat penutupan proyek** (semua tagihan supplier wajib terdaftar & tercadang sebelum proyek ditutup).
13. **Pengendalian Material (Material Control)** — Kuantitas material yang di-request vs dibeli vs terpakai vs sisa stok, **persentase terhadap RAB** per item material, peringatan jika melebihi anggaran; request material dari lapangan (SPV) harus tercatat & disetujui sebelum pembelian.
14. **Kas Kecil & Semua Pengeluaran Kecil Tercatat** — Semua pengeluaran (termasuk yang kecil: transfer bank, parkir, konsumsi, ongkos) wajib masuk buku kas dengan akun & kategori; tidak ada pengeluaran tanpa transaksi; rekap otomatis pengeluaran kecil (petty cash).
15. **Arsip Dokumen/Nota Terpusat** — Setiap transaksi wajib lampirkan nota/bukti (foto/PDF); tersimpan terorganisir per proyek, kategori, tanggal, supplier, dengan pencarian & unduh; tidak ada lagi nota tercecer.
16. **Laporan & Ekspor** — Rekap proyek, laba/rugi per proyek (berjalan & final), **cost control report** (anggaran vs realisasi per kategori & per item), aging AP/AR, arus kas per akun/bank, ekspor Excel/PDF, (opsional) impor data historis dari xlsx.
17. **Notifikasi** — Termin/jatuh tempo AP & AR, invoice overdue, progress tertinggal dari jadwal, SPK/BAST menunggu tanda tangan, **overbudget**, **material melebihi RAB**, saldo akun di bawah ambang.

---

## 3A. Solusi Pengendalian Biaya (Cost Control) & Masalah Kontraktor

Bagian ini memetakan masalah nyata kontraktor ke solusi di sistem.

### 3A.1 Informasi realtime yang harus tersedia kapan saja

| Kebutuhan informasi realtime | Solusi di sistem |
|---|---|
| Total material tertentu yang sudah dibeli sampai saat ini | Tabel `materials` + `material_transactions` (rencana/RAB, request, pembelian, pemakaian, retur) → kartu Material: qty RAB, qty dibeli, qty terpakai, sisa stok, % terhadap RAB, total rupiah |
| Posisi hutang ke banyak supplier (nominal beda, jatuh tempo beda) | Tabel `vendor_bills` (AP) per supplier/vendor: nomor tagihan, tanggal, jatuh tempo, nominal, dibayar, sisa, status, aging 0–30/31–60/61–90/>90; dashboard **Hutang Supplier** |
| Posisi piutang ke pemberi kerja/pemilik proyek | `invoices` + `invoice_payments` → dashboard **Piutang Klien**: total invoice, terbayar, sisa, jatuh tempo, overdue, aging; per klien/proyek |
| Melihat kapan saja secara realtime | Dashboard Direktur/Manajer memuat **kartu realtime**: kas, piutang, hutang, overbudget, material kritis; semua dihitung dari database (tanpa input ulang) |
| Mengendalikan cashflow | `CashflowService` per proyek & konsolidasi: proyeksi kas 4–12 minggu ke depan (dari termin, jatuh tempo AP/AR, rencana belanja), saldo per akun/bank, mutasi |
| Memantau apakah biaya keluar masih sesuai anggaran atau berlebihan | **Cost Control**: `budget_items` (dari RAB/HPP) vs komitmen (`contracts`/PO) vs aktual (`transactions`) per kategori & item; indikator hijau/kuning/merah; alert otomatis saat realisasi > anggaran |
| Total biaya langsung (bahan, upah, alat, subkon) + overhead | Kategori biaya dikelompokkan: **Langsung** = Bahan/Material, Upah (tukang/mandor), Alat (sewa), Subkon; **Overhead** = manajemen, kantor, transport, lain-lain; laporan `DirectCostSummary` per proyek & total |

### 3A.2 Masalah klasik kontraktor → pencegahan di sistem

| Masalah | Penyebab | Solusi / fitur pencegahan |
|---|---|---|
| **Tahu untung/tekor setelah proyek selesai** | Tidak ada laporan biaya berjalan; biaya baru direkap di akhir | **Laba/rugi berjalan (running P&L)** per proyek: `nilai kontrak − (biaya aktual + komitmen belum tertagih + estimasi sisa biaya)`. Tersedia setiap hari di dashboard; warning bila proyeksi margin < ambang |
| **Proyek selesai & lunas, masih ada tagihan vendor datang** | Tagihan supplier tidak dicatat saat barang/jasa diterima | **Wajib catat AP saat komitmen**: setiap PO/kontrak/serah terima barang memunculkan `vendor_bills`; **gate penutupan proyek**: proyek tidak bisa `selesai` jika masih ada komitmen tanpa tagihan tercatat atau AP belum lunas; **retensi/cadangan** (mis. 5%) ditahan sampai masa pemeliharaan selesai |
| **Di kertas untung, riilnya uang tidak ada** | Uang tertahan di piutang, uang muka belum terpakai, atau biaya tak tercatat | **Rekonsiliasi 3 laporan**: Laba/rugi (akrual) vs Arus kas vs Posisi piutang/hutang; laporan **"Kemanakah uangnya?"**: laba → piutang belum cair → DP belum terpakai → persediaan/material → kas; selisih tak terjelaskan ditandai |
| **Pengeluaran kecil diabaikan & tidak tercatat** | Tidak ada disiplin petty cash; transaksi kecil lewat tunai pribadi | **Kas Kecil (petty cash)** per proyek/kantor dengan saldo & pertanggungjawaban; semua pengeluaran (termasuk Rp2.500 transfer bank) wajib tercatat; kategori khusus pengeluaran kecil; laporan pengeluaran kecil otomatis; validasi transaksi tanpa kategori ditolak |
| **Material tidak terkendali (tukang terus request)** | Request verbal, tidak ada batas terhadap RAB | **Material Control**: request material oleh SPV (tercatat + foto), approval Manajer, cek otomatis **sisa anggaran item RAB**; qty melebihi RAB diblokir/diperingatkan; pembelian hanya dari request yang disetujui; laporan pemakaian vs RAB per material |
| **Nota & bukti transaksi tercecer** | Tidak ada sistem arsip | **Arsip Dokumen Terpusat**: lampiran wajib per transaksi (`receipt_path`), struktur folder proyek/kategori/tanggal/supplier, pencarian & preview, unduh bundle per proyek; dokumen SPK/BAST/invoice juga terarsip |

### 3A.3 Aturan sistem (guardrail) untuk pengendalian biaya

- **Satu pintu**: setiap pengeluaran harus berupa `transaction` dengan `project_id`, `cash_account_id`, `category_id`, `amount`, `date`, `supplier_id` (opsional), dan `receipt_path` (wajib untuk transaksi tunai/bank; dikecualikan dengan alasan + approval bila belum ada nota).
- **Komitmen dicatat lebih dulu**: kontrak/PO (`contracts`, `purchase_orders`) dan tagihan supplier (`vendor_bills`) dicatat sebelum/saat pembayaran, sehingga hutang selalu terlihat walaupun belum dibayar.
- **Anggaran sebagai batas**: setiap transaksi belanja dipetakan ke item anggaran (`budget_item_id`). Bila realisasi + komitmen > anggaran item → status **overbudget** + notifikasi Manajer/Direktur; transaksi tetap boleh dicatat dengan approval & catatan (agar realitas tercatat, bukan disembunyikan).
- **Penutupan proyek bertahap**: status `selesai` hanya boleh setelah (1) semua item progres 100%/checklist selesai, (2) semua AP/vendor bills tercatat & lunas atau dicadangkan, (3) BAST ditandatangani (untuk `baru`), (4) invoice pelanggan lunas, (5) laporan final (laba/rugi, kas, pertanggungjawaban kas kecil) dihasilkan & di-approve Direktur.
- **Realtime tanpa rekap manual**: semua angka dihitung dari query; tidak ada "total diinput manual" yang bisa salah (menghilangkan temuan A8).

### 3A.4 Tabel tambahan untuk pengendalian biaya

```
-- ANGGARAN & REALISASI (mapping transaksi ke anggaran)
budget_items(id, project_id, rab_item_id NULL, code, name, category_group[langsung|overhead],
             sub_group[bahan|upah|alat|subkon|overhead], budget_amount, sort)
-- Jika RAB sudah ada, budget_items diturunkan otomatis dari rab_items (satu baris per item);
-- untuk Pengadaan diturunkan dari hpp_items.
-- transactions.budget_item_id NULL → diperbolehkan untuk overhead non-proyek.

-- MATERIAL
materials(id, code, name, unit, category_id, is_active)
material_transactions(id, material_id, project_id, date, type[request|purchase|usage|return|transfer],
                      qty, unit_cost NULL, amount NULL, rab_item_id NULL, vendor_id NULL,
                      transaction_id NULL, nota_receipt_no NULL,
                      status[pending|approved|rejected] NULL, requested_by, approved_by, notes)
-- Stok per proyek = Σ purchase + Σ return − Σ usage − Σ transfer keluar (dihitung)
-- % terhadap RAB = (qty purchase / qty RAB) × 100% (qty RAB dari rab_items.volume untuk item material terkait)
material_stocks(id, material_id, project_id, qty_on_hand, updated_at) -- cache opsional (dihitung ulang)

-- HUTANG USAHA (AP)
vendor_bills(id, project_id NULL, vendor_id, contract_id NULL, po_id NULL,
             number, bill_date, due_date, amount, paid_amount,
             status[open|partial|paid|overdue|cancelled], notes, receipt_path, created_by)
vendor_bill_payments(id, vendor_bill_id, transaction_id, date, amount, cash_account_id, reference)
purchase_orders(id, number PO-000xx, project_id, vendor_id, contract_id NULL,
                date, expected_date, total_amount, status[draft|disetujui|dikirim|selesai|batal],
                approved_by, notes)
purchase_order_items(id, purchase_order_id, material_id NULL, rab_item_id NULL,
                     name, qty, unit, unit_cost, total_cost)

-- PIUTANG USAHA (AR) — pelengkap invoices
-- invoices(invoice_type[dp|termin|pelunasan|pengadaan], percent)
ar_aging dihitung dari invoices: due_date, paid_amount, sisa

-- KAS KECIL
petty_cashes(id, name, project_id NULL, cash_account_id, limit_amount, balance, is_active)
petty_cash_transactions(id, petty_cash_id, date, description, amount, category_id,
                        receipt_path, requested_by, approved_by, status[open|closed])

-- PROYEKSI & CLOSING
project_closings(id, project_id, closed_by, closed_at, laba_rugi_final,
                 total_ap, total_ar, cash_final, checklist_json, approved_by, notes)
```

Aturan hitung tambahan:
- `biaya_langsung = Σ realisasi bahan + upah + alat + subkon`; `overhead = Σ realisasi overhead`.
- `total_biaya_berjalan = biaya_langsung + overhead + komitmen_belum_tertagih (PO/kontrak − AP tercatat)`.
- `proyeksi_laba = nilai_kontrak − total_biaya_berjalan − estimasi_biaya_selesai`.
- `cash_bridge / "kemanakah uangnya"`: `laba_akrual = kas + piutang − hutang − dp_belum_terpakai − persediaan − biaya_tak_tercatat` (selisih harus 0; jika tidak, tampilkan item penyeimbang).
- `AP overdue = vendor_bills WHERE due_date < today AND status != paid`.
- `AR overdue = invoices WHERE due_date < today AND paid_amount < subtotal`.
- `material_over = (qty pembelian > volume RAB material) OR (total belanja material > budget)`.

---

## 3B. Modul Keuangan / Akuntansi (setara Accurate — double-entry, lengkap)

Selain buku kas proyek, sistem menyediakan **modul akuntansi penuh (double-entry)** dengan fitur setara **Accurate** (aplikasi akuntansi Indonesia): COA, jurnal umum otomatis & manual, buku besar, neraca saldo, laporan keuangan lengkap, tutup buku, pajak, aset tetap & penyusutan, multi-bagian, serta laporan per proyek/kantor.

### 3B.1 Fitur
- **Chart of Accounts (COA)** — bagan akun standar (Aset: kas/bank, piutang, persediaan, aset tetap; Kewajiban: hutang usaha, hutang bank, pajak; Ekuitas: modal, laba ditahan; Pendapatan; HPP; Beban langsung; Beban overhead; Beban lain).
- **Jurnal Umum (Journal Entries)** — input manual maupun **otomatis** (auto-posting) dari transaksi: pembelian material → Persediaan + Hutang/Kas; pembayaran vendor → Hutang + Kas; invoice klien → Piutang + Pendapatan; pembayaran klien → Kas + Piutang; upah → Beban Upah + Kas; sewa alat → Beban Alat + Kas; subkon → Beban Subkon + Hutang/Kas; DP diterima → Kas + Uang Muka Klien.
- **Buku Besar (General Ledger)** — mutasi & saldo per akun, filter periode/proyek.
- **Neraca Saldo (Trial Balance)** — saldo debit/kredit per akun; validasi balance.
- **Laporan Keuangan**:
  - **Laba Rugi (Income Statement)** — pendapatan, HPP, laba kotor, beban langsung, overhead, laba/rugi bersih; per proyek & konsolidasi.
  - **Neraca (Balance Sheet)** — aset, kewajiban, ekuitas per tanggal.
  - **Laporan Arus Kas (Cash Flow)** — operasional/investasi/pendanaan (metode langsung, dari mutasi kas/bank).
  - **Laba Rugi per Proyek** + **konsolidasi kantor**.
  - **Buku Pembantu**: Hutang (AP), Piutang (AR), Persediaan, Aset Tetap.
- **Periode Akuntansi & Tutup Buku** — periode bulanan/tahunan, **jurnal penutup**, kunci periode (tidak boleh edit jurnal periode yang sudah dikunci), saldo awal.
- **Pajak** — PPN masukan/keluaran, PPh (opsional), rekap per periode.
- **Aset Tetap & Penyusutan** — daftar aset (alat berat/kendaraan/peralatan), metode garis lurus, penyusutan bulanan otomatis (jurnal beban penyusutan + akumulasi).
- **Penyesuaian & Rekonsiliasi** — jurnal penyesuaian (akrual, prepaid, cadangan retensi), rekonsiliasi kas/bank (sudah ada) terhubung ke akun COA.
- **Pusat Biaya (Cost Center)** — setiap jurnal punya `project_id`/`cost_center_id` agar laporan per proyek/kantor.
- **Multi-perusahaan / entitas** (opsional) — jika MSC punya beberapa entitas; minimal satu entitas.
- **Dimensi/Bagian (Department & Proyek)** — setiap transaksi/jurnal dapat di-tag proyek, outlet, dan departemen; laporan per dimensi.
- **Anggaran (Budget) Akuntansi** — budget per akun per periode, laporan realisasi vs anggaran (variance).
- **Import/Export Akuntansi** — import jurnal & saldo awal dari Excel (format Accurate-like), export laporan ke Excel/PDF.
- **Riwayat & Audit** — log perubahan jurnal, siapa posting, waktu posting; nomor jurnal otomatis berurutan per periode.
- **Saldo Awal & Migrasi** — wizard saldo awal (kas/bank, piutang, hutang, persediaan, aset, modal, laba ditahan) untuk mulai dari neraca pembukaan Accurate/manual.
- **Fitur khas Accurate yang ditiru**: daftar akun bertingkat (parent-child, tipe akun & saldo normal), jurnal umum & jurnal khusus (kas keluar/masuk, pembelian, penjualan, memorial), kartu piutang per pelanggan & kartu hutang per supplier, daftar faktur pajak masukan/keluaran, rekonsiliasi bank dengan impor mutasi, penutupan periode, dan laporan komparatif antar periode.

### 3B.2 Pemetaan otomatis (auto-posting)
| Transaksi sistem | Debit | Kredit |
|---|---|---|
| Beli material tunai | Persediaan Material | Kas/Bank |
| Beli material kredit | Persediaan Material | Hutang Usaha (vendor) |
| Bayar hutang supplier | Hutang Usaha | Kas/Bank |
| Upah tukang/mandor | Beban Upah (proyek) | Kas/Bank |
| Sewa alat | Beban Alat (proyek) | Kas/Bank |
| Pembayaran subkon/fabrikasi | Beban Subkon / Hutang | Kas/Bank |
| Invoice klien (termin) | Piutang Usaha | Pendapatan Proyek |
| Terima DP klien | Kas/Bank | Uang Muka Klien (kewajiban) |
| Pembayaran invoice klien | Kas/Bank | Piutang Usaha |
| Overhead kantor | Beban Overhead | Kas/Bank |
| Penyusutan aset | Beban Penyusutan | Akumulasi Penyusutan |
| Penjualan barang (Pengadaan) | Piutang/Kas | Pendapatan + HPP (Persediaan keluar) |

### 3B.3 Tabel tambahan
```
chart_of_accounts(id, code, name, type[aset|kewajiban|ekuitas|pendapatan|hpp|beban|pendapatan_lain|beban_lain],
                  normal_balance[debit|kredit], parent_id NULL, is_header, is_active, description)
accounting_periods(id, name, start_date, end_date, status[open|closed], closed_by, closed_at)
journal_entries(id, number JE-000xx, date, period_id, description, reference_type, reference_id,
                project_id NULL, cost_center_id NULL, status[draft|posted|void], posted_by, posted_at, created_by)
journal_entry_lines(id, journal_entry_id, account_id, debit, credit, memo, project_id NULL, cost_center_id NULL)
fixed_assets(id, code, name, category, acquisition_date, acquisition_cost, salvage_value,
             useful_life_months, method[straight_line], accumulated_depreciation, book_value,
             project_id NULL, status[aktif|dilepas], notes)
depreciation_entries(id, fixed_asset_id, period_id, date, amount, journal_entry_id, created_at)
taxes(id, code, name, rate_percent, type[ppn_masukan|ppn_keluaran|pph], account_id, is_active)
```

Aturan hitung:
- Total debit setiap jurnal = total kredit (validasi sebelum `posted`).
- Saldo akun = Σ debit − Σ kredit (atau sebaliknya sesuai `normal_balance`) sampai tanggal laporan.
- **Validasi laporan**: Neraca seimbang (Aset = Kewajiban + Ekuitas); Laba rugi bersih = perubahan ekuitas periode; Trial balance total debit = total kredit.
- Jurnal periode `closed` tidak dapat diedit/dihapus; koreksi lewat jurnal penyesuaian di periode terbuka.
- Transaksi kas/bank otomatis membuat jurnal (jika `auto_posting` aktif) atau dapat di-posting manual oleh Akuntan.
- HPP Pengadaan = `hpp_items.total_cost`; pendapatan = nilai invoice; laba kotor = pendapatan − HPP.
- **Neraca per proyek** memakai `cost_center_id`/`project_id` pada tiap baris jurnal; akun antar-proyek (kas, hutang kantor) dikonsolidasi.

### 3B.4 Alur
1. Admin/SPV input transaksi operasional (kas, material, upah, AP/AR, invoice) → sistem membuat/menyiapkan jurnal otomatis (status `draft`).
2. **Akuntan/Keuangan** review & posting jurnal, lengkapi COA/pemetaan, jalankan penyesuaian & penyusutan.
3. Tutup periode (bulan) setelah rekonsiliasi bank & semua jurnal periode ter-posting.
4. Direktur/Manajer melihat laporan: Neraca, Laba Rugi, Arus Kas, Trial Balance, laba/rugi per proyek.

---

## 4. Arsitektur

```
Browser (Vue 3 + Inertia v3 + TS + Tailwind v4)
        │ props / form (Inertia)
        ▼
Laravel 13  ── Controllers / Actions / Policies / FormRequest
        │                 │
        ▼                 ▼
   Eloquent (MySQL)   Services (RABCalculator, ProgressCalculator,
        │             CashflowService, CashAccountService, InvoiceService,
        │             FeeCalculator, BankReconciliationService,
        │             DocumentTemplateService, SpkService, BastService)
        ▼
  Queue/Jobs → Notifikasi, Generate PDF (dompdf/snappy)
```

- **Backend 100% pure PHP** di atas **Laravel 13** (`laravel/laravel` ^13.0) + **Inertia.js v3** (`inertiajs/inertia-laravel` ^3.0) + **Vue 3.5** (`@inertiajs/vue3` ^3.0), tanpa Rust / bahasa lain. Impor xlsx memakai `phpoffice/phpspreadsheet` atau `maatwebsite/excel`, kalkulasi laporan di PHP (`app/Services`).
- **Inertia v3** untuk seluruh halaman (server-driven props), Vue Composition API + TypeScript.
- **Outlet sebagai entitas inti**: semua data (proyek, RAB/HPP, kontrak, progres, keuangan, invoice, checklist, SPK, BAST, timeline) menggantung ke `outlet_id` + `procurement_type` (`Baru`/`Renovasi`/`Pengadaan`). URL dan menu utama berbasis Outlet. **Grid/List Outlet** adalah halaman pertama setelah login, menampilkan identitas + lokasi lengkap tiap outlet dan jumlah record `Renovasi`/`Pengadaan`/`Baru` per outlet.
- **UI** memakai komponen shadcn-vue berbasis `reka-ui` di `resources/js/components/ui` dengan layout `AppLayout` / `AuthLayout`.
- **Auth** dibangun dengan Laravel Breeze-style (login, register, lupa password, verifikasi email, settings profil) + **RBAC** (role + permission + policy per proyek).
- **Ziggy** untuk routing di Vue.
- Storage bukti nota/foto/dokumen di `storage/app/private` (dev: `public`), akses via signed URL.
- Menu navigasi di-render sesuai role/permission pengguna (lihat bagian 6) dan **jenis pengadaan** (matriks bagian 0).

---

## 5. Rancangan Data (tabel utama)

```
users(id, name, email, password, role_id, client_id NULL, is_active)
outlets(id, code, name, legal_name NULL, brand, address, city, district, province,
        postal_code, latitude, longitude, phone, email, manager_name, pic_name,
        outlet_type[pusat|cabang|mitra], status[aktif|renovasi|tutup],
        opened_at, closed_at, notes, photo_path, created_by)
-- outlets = master outlet lengkap: identitas (kode, nama, legal_name, brand), alamat lengkap
-- (address, city, district, province, postal_code, lat/long), kontak (phone, email,
-- manager_name, pic_name), tipe, status, tanggal buka/tutup, foto, catatan.
-- Statistik berjalan (tidak disimpan, dihitung dari projects):
--   renovasi_count   = COUNT(projects WHERE outlet_id = X AND procurement_type = 'renovasi')
--   pengadaan_count  = COUNT(projects WHERE outlet_id = X AND procurement_type = 'pengadaan')
--   baru_count       = COUNT(projects WHERE outlet_id = X AND procurement_type = 'baru')
--   total_nilai      = SUM(rab_total) / SUM(hpp) per outlet
--   last_activity_at = MAX(projects.end_date) atau MAX(transactions.date)
projects(id, code, outlet_id, procurement_type[baru|renovasi|pengadaan],
         title, client_id, agent_name, location, city, province,
         scope_area, start_date, end_date, rab_total, fee_percent, margin_percent,
         status[draft|aktif|selesai|batal], created_by)
-- procurement_type = 'baru' (pembangunan store baru) | 'renovasi' (store eksisting)
--                  | 'pengadaan' (pembelian barang/jasa, pakai HPP)
-- scope_area untuk renovasi (mis. "Dapur", "Listrik", "Banner") dan kosong untuk baru.
clients(id, name, pic_name, address, phone, email, purchase_request_no)

-- VENDOR / MITRA
vendors(id, name, type[subkontraktor|supplier|fabricator|hpl|banner|tenaga],
        pic_name, phone, email, address, npwp, category,
        bank_account_id NULL, is_active)
contracts(id, project_id, vendor_id, kind[rab|vendor|fabrikasi|hpl|banner|pengadaan],
          title, total_value, fee_percent, status, approved_at)
contract_terms(id, contract_id, sequence, name, percent, amount)
payments(id, contract_id, term_id, transaction_id NULL, date, amount,
         direction[in|out], reference, note)

-- RAB & HPP
rab_versions(id, project_id, kind[rab|hpp], version, is_approved, approved_by,
             total_value, fee_percent, notes)
rab_categories(id, rab_version_id, code A..G, name, sort)
rab_items(id, rab_category_id, no, name, spec, volume, unit, unit_price,
          total_price, weight_percent, vendor_id NULL, sort)
-- HPP (procurement_type 'pengadaan'): item barang/jasa dengan harga beli & vendor
hpp_items(id, project_id, no, name, spec, qty, unit, unit_cost,
          total_cost, vendor_id NULL, contract_id NULL, sort)
progress_entries(id, rab_item_id, percent, note, reported_by, reported_at)  -- history
categories(id, name, type[masuk|keluar], code, is_active)

-- MASTER BANK & MANAJEMEN KAS
banks(id, code, name, short_name, is_active, notes)                 -- master bank (BCA, BRI, Mandiri, BNI, …)
bank_accounts(id, bank_id, account_name, account_number,
              purpose[operasional|proyek|giro|payroll|vendor|escrow],
              currency IDR, opening_balance, opening_date, is_active, notes)
cash_accounts(id, name, type[kas_tunai|bank|e_wallet],
              bank_account_id NULL, opening_balance, opening_date, is_active)
transactions(id, project_id NULL, cash_account_id, date,
             type[masuk|keluar|transfer], category_id, amount,
             description, reference_no, receipt_path,
             budget_item_id NULL, supplier_id NULL, vendor_bill_id NULL,
             material_transaction_id NULL, is_small_expense DEFAULT false,
             transfer_group_id NULL, counterpart_account_id NULL,
             created_by, updated_by)
transaction_allocations(id, transaction_id, project_id, amount)     -- biaya multi-proyek
bank_reconciliations(id, bank_account_id, period_start, period_end,
                     statement_balance, system_balance,
                     status[draft|selesai], note, reconciled_by, reconciled_at)

-- INVOICE
invoices(id, number INV-000xx, project_id, client_id, rab_version_id NULL,
         issue_date, due_date, subtotal, paid_amount, status, notes)
invoice_items(id, invoice_id, name, volume, unit, unit_price, total_price)
invoice_payments(id, invoice_id, date, amount, reference, cash_account_id)

-- DOKUMEN: TEMPLATE, SPK, BAST
document_templates(id, code, name, kind[spk|bast],
                   procurement_type[baru] DEFAULT 'baru',
                   body_html TEXT,                   -- template dengan placeholder dinamis
                   variables JSON,                   -- daftar placeholder & sumber datanya
                   header_html NULL, footer_html NULL,
                   paper[legal|a4|a5], orientation[portrait|landscape],
                   is_default, is_active, version, created_by)
spks(id, number SPK-000xx/OUTLET/YYYY, project_id, contract_id, vendor_id,
     template_id, title, scope_of_work, total_value,
     start_date, end_date, term_summary JSON,
     status[draft|terbit|ditandatangani|selesai|batal],
     issued_by, issued_at, signed_vendor_at, signed_msc_at,
     signed_vendor_path, signed_msc_path, document_path, notes, created_by)
basts(id, number BAST-000xx/OUTLET/YYYY, project_id, spk_id, contract_id, vendor_id,
      template_id, title, welfare_period_start, welfare_period_end, handover_date,
      content_summary JSON, status[draft|terbit|ditandatangani|selesai|batal],
      issued_by, issued_at, signed_vendor_at, signed_msc_at,
      signed_vendor_path, signed_msc_path, document_path, notes, created_by)

-- TIMELINE
timelines(id, project_id, name, start_date, end_date, status[aktif|selesai|batal], created_by)
timeline_items(id, timeline_id, rab_item_id NULL, name, start_date, end_date,
               actual_start NULL, actual_end NULL, weight_percent,
               progress_percent, depends_on_item_id NULL, sort)

checklists(id, project_id, title, inspection_date, inspector_name, status)
checklist_items(id, checklist_id, section, no, name, volume, result[sesuai|perbaikan], note, photo_path)
project_issues(id, project_id, aspect, issue, action, pic, status, due_date, resolved_at)
```

Aturan hitung:
- `weight_percent = total_price / total_rab` (disimpan atau dihitung saat approve).
- `progress % = Σ(weight_percent × progress_entry terakhir per item)`.
- Rekap kategori = Σ(weight item) vs Σ(weight × progress).
- `saldo kas proyek = Σ transaksi masuk − Σ transaksi keluar` per proyek (dihitung, bukan kolom).
- `saldo akun kas/bank = opening_balance + Σ masuk − Σ keluar ± transfer` per `cash_account` (dihitung sistem, bukan kolom manual).
- `mutasi antar akun` = sepasang transaksi `transfer` (keluar dari akun asal, masuk ke akun tujuan) yang terhubung `transfer_group_id`, tidak dihitung sebagai biaya proyek.
- `rekonsiliasi bank`: saldo sistem vs saldo rekening koran = selisih; status selesai hanya jika selisih 0 atau diberi catatan.
- `total kas konsolidasi = Σ saldo semua akun`; laporan kas per bank (via `bank_accounts`) dan per proyek (via `transactions.project_id`).
- `margin = fee_percent × nilai kontrak` (3% default Karawang/Bandung, 5% Karang Ploso) — konfirmasi ke pemilik.
- Invoice termin: `amount = subtotal × percent` sesuai pola termin klien (50/30/20 atau yang dipilih).
- **HPP (`Pengadaan`)**: `total_cost = qty × unit_cost`; `nilai pengadaan = Σ hpp_items.total_cost`; margin = `(nilai jual − HPP)` atau `fee_percent × nilai`.
- **SPK**: `total_value = contract.total_value` (atau Σ item yang dipilih dari RAB); `term_summary` diambil dari `contract_terms`.
- **BAST**: `content_summary` = ringkasan pekerjaan selesai (dari checklist/progres 100%) + data serah terima; `welfare_period` = masa pemeliharaan.
- **Timeline**: `deviation = actual_end − end_date`; progress timeline = Σ(weight × progress item).

---

## 6. RBAC — Role & Hak Akses Lengkap

**6 role:** `direktur`, `manajer`, `akuntan`, `spv`, `admin`, `customer`.

Prinsip: **least privilege** — data keuangan sensitif (margin, biaya, laba, saldo bank) untuk Direktur, Manajer & Akuntan (sebatas pembukuan); Customer hanya melihat data miliknya sendiri.

| Role | Cakupan data | Hak utama |
|---|---|---|
| **Direktur** | Semua outlet & proyek, semua data termasuk margin/laba & saldo bank | Lihat & setujui: RAB/kontrak, invoice, laporan laba/rugi, neraca, margin, semua transaksi & mutasi kas; approve diskon/termin; kelola Master Bank & template SPK/BAST; lihat semua laporan & audit trail; kelola user Admin/Manajer/Akuntan/SPV; export semua data; tidak menginput transaksi harian (read + approval) |
| **Manajer** | Semua outlet & proyek (operasional), data keuangan & kas | CRUD proyek, outlet, RAB/HPP, kontrak, progres, timeline, checklist, evaluasi, transaksi, invoice, **SPK & BAST**; kelola master (klien, vendor/mitra, kategori, **bank & akun kas**, **template SPK/BAST**); catat transfer antar akun & rekonsiliasi; setujui progres/checklist SPV; lihat margin & laporan keuangan; kelola user Akuntan/SPV/Admin |
| **Akuntan (Keuangan)** | Semua data keuangan & akuntansi perusahaan + per proyek | **Pembukuan penuh (mirip Accurate)**: kelola **COA**, buat/edit/posting **jurnal umum & penyesuaian**, review jurnal otomatis dari transaksi, **tutup buku/buka periode**, buat **jurnal penutup**, kelola **pajak** (PPN/PPh) & **aset tetap/penyusutan**, rekonsiliasi bank, kelola invoice & pembayaran (catat), verifikasi hutang/piutang, lihat & ekspor laporan keuangan (Neraca, Laba Rugi, Arus Kas, Trial Balance, Buku Besar, laba/rugi per proyek), lihat margin & biaya; **tidak boleh** ubah/approve RAB & harga kontrak, tidak kelola user/master proyek |
| **SPV** | Proyek yang ditugaskan (`project_user`) | Input & edit progres per item, timeline, checklist pemeriksaan, kendala/evaluasi, foto lapangan; ajukan usulan RAB/transaksi/request material; lihat RAB, progres, keuangan operasional proyeknya (tanpa margin/laba/saldo bank); tidak boleh approve invoice atau ubah harga; tidak ada akses data master |
| **Admin** | Semua data operasional (bukan master harga & bukan pembukuan) | Entry transaksi keuangan (masuk/keluar, kategori, **pilih akun kas/bank**, nota), input progres/checklist/timeline atas nama tim, buat & cetak invoice dari RAB/HPP, **terbitkan SPK & BAST dari template**, kelola data proyek/outlet/klien/vendor/kategori, kelola user (tanpa Direktur), upload dokumen; **tidak boleh** ubah/approve RAB, ubah harga kontrak, ubah margin, kelola Master Bank/template, akses COA/jurnal/laporan laba/rugi |
| **Customer** | Hanya outlet & proyek miliknya (`client_id` = miliknya) | Read-only: lihat progres proyek, timeline, RAB yang di-approve (harga kontrak), invoice & status pembayaran, checklist hasil, dokumen (SPK/BAST yang ditandatangani), unduh/print invoice & laporan progres; tidak melihat biaya internal, margin, vendor, subkontraktor, transaksi internal, akuntansi, atau data bank; tidak boleh input/ubah apa pun |

### 6.1 Matriks Permission (ringkas)

| Resource / Aksi | Direktur | Manajer | Akuntan | SPV | Admin | Customer |
|---|---|---|---|---|---|---|
| Lihat dashboard global | ✅ | ✅ | ✅ (keuangan) | ⚠️ proyeknya | ✅ | ❌ |
| Kelola Outlet (CRUD + detail lokasi) | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ |
| Lihat daftar outlet (grid/list + statistik renovasi/pengadaan) | ✅ | ✅ | ✅ | ⚠️ proyeknya | ✅ | ⚠️ miliknya |
| Kelola Proyek (CRUD) | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ (lihat miliknya) |
| Kelola Klien / Vendor / Kategori | ❌ | ✅ | ⚠️ lihat vendor untuk jurnal | ❌ | ✅ | ❌ |
| Master Bank & rekening (CRUD) | ✅ (lihat/approve) | ✅ | ⚠️ lihat untuk rekonsiliasi | ❌ | ❌ | ❌ |
| Akun kas/bank (CRUD) | ❌ | ✅ | ⚠️ lihat & rekonsiliasi | ❌ | ⚠️ lihat saja | ❌ |
| Saldo per akun / konsolidasi | ✅ | ✅ | ✅ | ❌ | ⚠️ lihat saldo akun proyek | ❌ |
| Transaksi kas: CRUD | ❌ | ✅ | ⚠️ verifikasi/posting | ⚠️ ajukan | ✅ | ❌ |
| Transaksi kas: lihat detail | ✅ | ✅ | ✅ | ⚠️ operasional proyeknya | ✅ | ❌ |
| Transfer antar akun | ✅ (approve) | ✅ | ⚠️ catat | ❌ | ✅ | ❌ |
| Rekonsiliasi bank | ✅ | ✅ | ✅ | ❌ | ⚠️ isi draft | ❌ |
| **COA (Chart of Accounts)**: kelola | ✅ (lihat) | ⚠️ lihat | ✅ | ❌ | ❌ | ❌ |
| **Jurnal Umum / Penyesuaian**: buat & posting | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ |
| **Jurnal otomatis** dari transaksi | ✅ (lihat) | ✅ (lihat) | ✅ (review/posting/void) | ❌ | ❌ | ❌ |
| **Tutup buku / buka periode** | ✅ (approve) | ❌ | ✅ | ❌ | ❌ | ❌ |
| **Laporan Akuntansi** (Neraca, Laba Rugi, Arus Kas, Trial Balance, Buku Besar) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| **Pajak & Aset Tetap/Penyusutan** | ✅ (lihat) | ⚠️ lihat | ✅ | ❌ | ❌ | ❌ |
| RAB/HPP: lihat | ✅ | ✅ | ✅ (untuk pembukuan) | ⚠️ proyeknya | ✅ | ⚠️ miliknya (approved) |
| RAB/HPP: buat/edit item & harga | ❌ | ✅ | ❌ | ⚠️ usulan | ❌ | ❌ |
| RAB: approve/finalisasi | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Kontrak & termin: lihat | ✅ | ✅ | ✅ | ⚠️ proyeknya | ✅ | ❌ |
| Kontrak: buat/edit | ❌ | ✅ | ❌ | ❌ | ✅ (administrasi) | ❌ |
| Progres & Timeline: input/edit | ❌ | ✅ | ❌ | ⚠️ proyeknya | ✅ | ❌ |
| Checklist & Evaluasi: isi | ❌ | ✅ | ❌ | ⚠️ proyeknya | ✅ | ❌ |
| Checklist: lihat hasil | ✅ | ✅ | ❌ | ⚠️ proyeknya | ✅ | ⚠️ miliknya |
| Template SPK/BAST: kelola | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| SPK/BAST: terbitkan dari template | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ |
| SPK/BAST: approve/tanda tangan MSC | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| SPK/BAST: lihat & cetak | ✅ | ✅ | ⚠️ lihat | ⚠️ proyeknya | ✅ | ⚠️ miliknya (ditandatangani) |
| Invoice: buat/kirim | ❌ | ✅ | ✅ | ❌ | ✅ | ❌ |
| Invoice: approve / batalkan | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Invoice: lihat & cetak | ✅ | ✅ | ✅ | ⚠️ proyeknya | ✅ | ⚠️ miliknya |
| Pembayaran: catat | ❌ | ✅ | ✅ | ❌ | ✅ | ❌ |
| Margin / laba-rugi / fee | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| Laporan global & export | ✅ | ✅ | ✅ (keuangan) | ⚠️ proyeknya | ⚠️ operasional saja | ❌ |
| Audit trail | ✅ | ✅ | ⚠️ jejak jurnal | ❌ | ❌ | ❌ |
| Kelola User | ✅ (Admin/Manajer/Akuntan/SPV) | ⚠️ (Admin/Akuntan/SPV) | ❌ | ❌ | ⚠️ (Admin/SPV, bukan Direktur/Manajer/Akuntan) | ❌ |
| Role assignment | ✅ | ⚠️ terbatas | ❌ | ❌ | ⚠️ terbatas | ❌ |
| Settings pribadi (profil, password, 2FA) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |

Keterangan: ✅ penuh · ⚠️ terbatas (baris/cakupan dijelaskan) · ❌ tidak ada akses.

### 6.2 Implementasi & data RBAC

```
roles(id, name[code], label)
permissions(id, code, label, group)        -- mis. rab.approve, finance.view_margin, bank.manage,
                                            --      template.manage, spk.issue, bast.issue, spk.sign,
                                            --      accounting.coa.manage, accounting.journal.post,
                                            --      accounting.period.close, accounting.report.view
role_permissions(role_id, permission_id)
users(id, name, email, password, role_id, client_id NULL, is_active)
project_user(user_id, project_id)           -- penugasan SPV/Admin/Manajer/Akuntan ke proyek
-- customer: users.client_id diisi id klien miliknya
```

- Paket: `spatie/laravel-permission` (tabel `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`) — tetap pure PHP.
- `ProjectPolicy` / `ScopedQuery`: SPV dibatasi `project_user`; Customer dibatasi `client_id` + hanya data yang di-approve; Akuntan melihat semua data keuangan & jurnal tetapi tidak boleh mengubah master proyek/harga.
- Middleware + helper `Gate::allows()` di controller/route, dan `can` / `role` di shared Inertia props untuk menyembunyikan menu Vue.
- Seeder: **6 role** + permission matriks di atas + 1 akun Direktur awal (dari env) + akun contoh Manajer/Akuntan/SPV/Admin/Customer.
- Setiap role punya halaman **Users & Role** (khusus yang berwenang) untuk assign role & penugasan proyek.
- `client_id` pada Customer menjadi filter wajib di semua query (proteksi kebocoran data antar customer).
- **Pemisahan tugas (segregation of duties)**: yang menginput transaksi (Admin/SPV) bukan yang memposting jurnal (Akuntan); yang memposting jurnal bukan yang approve laporan/tutup buku (Direktur).

---

## 7. Alur Bisnis Utama

0. **Buat/pilih Outlet** → pilih **jenis pengadaan** (`Baru` = bangun store baru; `Renovasi` = store eksisting + isi area/cakupan; `Pengadaan` = pembelian barang/jasa dengan HPP) → modul yang tersedia otomatis mengikuti matriks bagian 0.
1. **Setup proyek** → Klien, proyek (melekat ke outlet + `procurement_type`), RAB versi pelanggan (`Baru`/`Renovasi`) atau **HPP** (`Pengadaan`) di-approve, lalu sub-kontrak (Vendor/Fabrikasi/HPL) yang menunjuk item RAB/HPP.
2. **Termin pelanggan** → Buat invoice dari RAB/HPP (pilih termin & persentase) → kirim → catat pembayaran ke akun kas/bank tujuan → status otomatis (DP 50%, Termin 2 30%, Termin 3 15–20%, Pelunasan 5%).
3. **Progres & Timeline** (`Baru`/`Renovasi`) → SPV/Admin input progres per item (0–100%) & milestone timeline → sistem hitung bobot → rekap kategori & total → dashboard; Manajer verifikasi; keterlambatan terdeteksi dari rencana vs realisasi.
4. **SPK & BAST** (`Baru`) → Manajer/Admin pilih **template SPK** → data vendor/mitra, nilai anggaran/RAB, termin, tanggal & item pekerjaan terisi otomatis → terbitkan → tanda tangan (vendor & MSC) → cetak/PDF. Setelah pekerjaan selesai, terbitkan **BAST** dari template dengan data serah terima & masa pemeliharaan.
5. **Keuangan & Kas** → Setiap transaksi masuk/keluar diberi `project_id` + kategori + **akun kas/bank (`cash_account_id`)**; pembayaran vendor/subkontraktor otomatis terhubung ke `contract_terms` (DP/Termin 1..4) atau SPK. Transfer dana antar rekening dicatat sebagai pasangan `transfer` (tidak masuk biaya proyek). Saldo tiap akun dan total kas konsolidasi dihitung otomatis; rekonsiliasi bank dilakukan per periode.
6. **Checklist & Evaluasi** → SPV inspeksi dengan tanggal & pemeriksa → tandai Sesuai / Perlu Perbaikan + catatan + foto → kendala dicatat di Evaluasi.
7. **Invoice & approval** → Admin/Manajer buat invoice dari RAB/HPP → Direktur approve → Customer melihat & mengunduh invoice miliknya.
8. **Penutupan proyek** → Semua item 100%, checklist selesai, BAST ditandatangani, invoice lunas, laporan laba/rugi per proyek dan posisi kas per akun/bank dihasilkan (Direktur/Manajer).

---

## 8. Halaman & Navigasi (Inertia/Vue)

- **Dashboard per role**: Direktur/Manajer (semua outlet, nilai kontrak, kas konsolidasi & saldo per bank, margin, laba, progres rata-rata, invoice jatuh tempo, SPK/BAST menunggu tanda tangan); SPV (proyek yang ditugaskan); Admin (operasional & invoice); Customer (progres + invoice miliknya).
- **Outlet (grid/list utama)**:
- **Grid/List Outlet**: kartu/tabel semua outlet dengan **identitas lengkap** (kode, nama, brand, alamat, kota, provinsi, telepon, PIC/manajer, status) + **statistik record per outlet**: **`Renovasi: N×`**, **`Pengadaan: N×`**, **`Baru: N×`**, total nilai, terakhir aktivitas. Bisa toggle **Grid ⟷ List**, filter (kota/provinsi/status/tipe), search, dan sort (nama, jumlah renovasi, jumlah pengadaan, aktivitas terakhir).
- **Detail Outlet**: header identitas lengkap (nama, legal name, brand, alamat lengkap + peta dari lat/long, kontak, manajer/PIC, tipe, status, tanggal buka, foto) + ringkasan angka (**Baru / Renovasi / Pengadaan berapa kali**, total nilai, progres terakhir) + tab riwayat: **Proyek Baru**, **Renovasi**, **Pengadaan**, **Keuangan gabungan**, **Vendor/Mitra**, **Dokumen**.
- **Record berulang per outlet**: setiap proyek `renovasi`/`pengadaan`/`baru` yang dibuat pada outlet otomatis menambah hitungan di outlet tersebut (outlet bisa direnovasi berkali-kali dan diadakan berkali-kali); riwayat lengkap tampil di detail outlet.
- Customer hanya melihat outlet miliknya (`client_id`).
- Proyek: daftar dengan filter **jenis pengadaan (Baru / Renovasi / Pengadaan)** + filter outlet; detail dengan **tab yang tampil sesuai matriks (bagian 0)**: Ringkasan, RAB/HPP, Progres, Timeline, Keuangan, Invoice, **SPK**, **BAST**, Vendor/Mitra, Checklist, Evaluasi, Dokumen. Customer tidak melihat tab Keuangan.
- RAB/HPP: editor item per kategori dengan perhitungan otomatis, versi & approval (tombol approve hanya Direktur); HPP untuk `Pengadaan` dengan vendor per item.
- Kontrak/Vendor/Mitra: daftar vendor, kontrak, termin & pembayaran; riwayat proyek per vendor (tidak terlihat oleh Customer).
- **Timeline**: Gantt/milestone per proyek, rencana vs realisasi, keterlambatan.
- **Keuangan**: buku kas per proyek + filter kategori/bulan/akun + rekap bulanan + export (tanpa kolom margin untuk Admin/SPV).
- **Cost Control (Pengendalian Biaya)**: dashboard anggaran vs komitmen vs realisasi per kategori & item (hijau/kuning/merah), total biaya langsung (bahan/upah/alat/subkon) + overhead, proyeksi laba/rugi berjalan, laporan **"Kemanakah uangnya?"** (laba vs kas vs piutang vs hutang vs DP vs persediaan).
- **Material Control**: daftar material + qty RAB vs dibeli vs terpakai vs sisa, % terhadap RAB, form request material lapangan (SPV) + approval (Manajer), peringatan over-RAB.
- **Hutang & Piutang (AP/AR)**: dashboard **Hutang Supplier** (vendor_bills: nominal, jatuh tempo, sisa, aging, status) dan **Piutang Klien** (invoices: nominal, terbayar, sisa, aging, overdue); form tagihan supplier + pembayaran; PO.
- **Kas Kecil (Petty Cash)**: saldo, pengeluaran kecil, pertanggungjawaban; semua transaksi kecil tercatat.
- **Arsip Nota/Dokumen**: galeri & pencarian nota per proyek/kategori/tanggal/supplier, preview & unduh bundle.
- **Master Bank**: daftar bank (BCA, BRI, Mandiri, BNI, …) + rekening per bank (nomor, atas nama, peruntukan: operasional/proyek/giro/payroll/vendor/escrow), saldo awal, status aktif.
- **Manajemen Kas (Kas & Bank)**: daftar akun kas/bank (kas tunai, rekening, e-wallet) dengan saldo berjalan, mutasi per akun, form transfer antar akun, laporan saldo konsolidasi, **rekonsiliasi bank** (input saldo koran vs saldo sistem, selisih, catatan, selesai).
- Invoice: daftar, form, preview cetak PDF (format INV-00086), status & pembayaran; tampilan Customer read-only + unduh.
- Progress: input cepat per item + rekap kategori + riwayat.
- Checklist: form pemeriksaan + preview cetak (Customer melihat hasil).
- Master data: proyek, outlets, klien, vendor/mitra, kategori, **Master Bank**, **akun kas/bank**, **template SPK/BAST**, **pengguna & role (RBAC)**.
- **Akuntansi (menu khusus Direktur/Manajer/Akuntan)**: COA bertingkat, Jurnal Umum (manual + otomatis), Buku Besar, Trial Balance, Neraca, Laba Rugi, Arus Kas, Buku Pembantu AP/AR/Persediaan/Aset Tetap, Periode & Tutup Buku, Aset Tetap & Penyusutan, Pajak, Saldo Awal, laporan komparatif per periode/proyek.
- Laporan: per proyek (kontrak vs realisasi vs margin; HPP vs penjualan untuk `Pengadaan`), aging piutang, arus kas per akun/bank, rekap semua proyek — akses Direktur/Manajer.

---

## 8A. Template Dokumen Dinamis (SPK & BAST)

**Konsep:** SPK dan BAST **tidak diketik ulang**. Pengguna memilih **template** (bisa dikelola di menu Template), sistem mengisi placeholder secara otomatis dari data proyek/vendor/anggaran, lalu menghasilkan dokumen (PDF/cetak) dengan nomor dokumen otomatis.

### 8A.1 Alur
1. Admin/Manajer membuka proyek `Baru` → tab **SPK** (atau **BAST**) → **Terbitkan dari Template**.
2. Pilih template (mis. "SPK Subkontraktor", "SPK Fabrikasi", "BAST Serah Terima").
3. Pilih **vendor/mitra** dan **kontrak / item RAB** yang dicakup → sistem menarik nilai anggaran, termin, ringkasan pekerjaan.
4. Isi field khusus (tanggal mulai/selesai, masa pemeliharaan, catatan) → simpan → status `draft` → `terbit`.
5. Tanda tangan: cetak untuk TTD basah **atau** unggah scan/paraf digital (vendor & MSC) → status `ditandatangani` → `selesai` (untuk BAST: setelah masa pemeliharaan).
6. Dokumen tersimpan (`document_path`), dapat diunduh Admin/Manajer/Direktur (semua) dan Customer (hanya yang ditandatangani untuk proyeknya).

### 8A.2 Placeholder dinamis (contoh)
| Placeholder | Sumber data |
|---|---|
| `{{spk_number}}`, `{{bast_number}}` | `spks.number`, `basts.number` (otomatis `SPK-000xx/OUTLET/YYYY`) |
| `{{project_title}}`, `{{outlet_name}}`, `{{outlet_address}}` | `projects`, `outlets` |
| `{{procurement_type}}` | `baru` / `renovasi` / `pengadaan` |
| `{{client_name}}`, `{{client_pic}}`, `{{purchase_request_no}}` | `clients` |
| `{{vendor_name}}`, `{{vendor_address}}`, `{{vendor_pic}}`, `{{vendor_phone}}`, `{{vendor_npwp}}` | `vendors` |
| `{{contract_value}}`, `{{fee_percent}}`, `{{margin_value}}` | `contracts`, `projects` |
| `{{scope_of_work}}` / `{{rab_summary_table}}` | `rab_items` (item yang dipilih / ringkasan kategori) |
| `{{term_summary_table}}` | `contract_terms` (DP/Termin 1..4, persentase, nominal) |
| `{{start_date}}`, `{{end_date}}`, `{{handover_date}}`, `{{welfare_period}}` | `spks` / `basts` |
| `{{company_name}}`, `{{company_address}}`, `{{company_phone}}` | konfigurasi perusahaan |
| `{{signatory_msc_name}}`, `{{signatory_msc_title}}` | `document_templates` / pengaturan perusahaan |

### 8A.3 Template default (seed)
- **SPK Subkontraktor** — untuk `baru` + vendor tipe subkontraktor.
- **SPK Fabrikasi** — untuk `baru` + vendor fabricator.
- **SPK HPL / Banner** — untuk `baru` + vendor HPL / banner.
- **BAST Serah Terima Pekerjaan** — untuk `baru`.
- Template dapat ditambah/diubah Direktur & Manajer (HTML dengan placeholder, header/footer, ukuran kertas, orientasi), versi template disimpan agar dokumen lama tidak berubah.

### 8A.4 Validasi
- SPK/BAST hanya bisa dibuat bila `procurement_type = 'baru'`.
- Nilai SPK harus sama dengan kontrak (atau total item RAB yang dipilih) — tampil peringatan jika beda.
- Nomor dokumen unik & berurutan per outlet/tahun.
- Tidak bisa hapus dokumen yang sudah `ditandatangani`; hanya batalkan dengan alasan (audit trail).

---

## 9. Roadmap Implementasi

| Fase | Lingkup | Estimasi |
|---|---|---|
| 0. Persiapan | Finalisasi skema, konfirmasi aturan bisnis (fee 3/5/10%, termin, margin, aturan `Renovasi` & `Pengadaan`/HPP, daftar bank/rekening, format template SPK/BAST), setup MySQL & env | 3–4 hari |
| 1. Master, Auth & RBAC | Migrasi tabel master termasuk **outlet** & **jenis pengadaan (Baru/Renovasi/Pengadaan)**, seeder **6 role + permission**, halaman **grid/list outlet** (identitas + lokasi + statistik renovasi/pengadaan) / detail outlet / proyek / klien / vendor / kategori / **pengguna & role** | 6–8 hari |
| 2. RAB, HPP & Kontrak | Editor RAB, **HPP untuk Pengadaan**, bobot otomatis, versi & approval, sub-kontrak (vendor/fabrikasi/HPL) | 6–8 hari |
| 3. Master Bank, Kas & Keuangan | **Master Bank + rekening**, **akun kas/bank**, saldo awal, buku kas per proyek, kategori, rekap bulanan, saldo otomatis, transfer antar akun, rekonsiliasi, bukti nota | 7–9 hari |
| 4. Invoice & Termin | Invoice otomatis dari RAB/HPP, pembayaran (pilih akun kas/bank), status, PDF | 5–6 hari |
| 5. Progres & Timeline | Input progres, perhitungan bobot, **milestone/Gantt timeline**, dashboard & rekap kategori | 5–7 hari |
| 6. SPK & BAST (Template) | **Editor template dinamis**, placeholder, terbitkan SPK & BAST otomatis dari vendor/anggaran/termin, TTD, PDF — khusus `Baru` | 6–8 hari |
| 7. Checklist & Evaluasi | Checklist pemeriksaan, kendala, foto, PDF | 3–4 hari |
| 8. Pengendalian Biaya (Cost Control) | Budget items otomatis dari RAB/HPP, anggaran vs komitmen vs realisasi, biaya langsung + overhead, proyeksi laba berjalan, laporan "Kemanakah uangnya?", alert overbudget | 6–8 hari |
| 9. Material Control, AP & Arsip | Master material, request/purchase/usage + cek RAB, PO, **hutang supplier (AP)** + aging, **piutang (AR)** + aging, kas kecil, arsip nota terpusat | 6–8 hari |
| 9a. Modul Akuntansi (Accurate-like) | **COA bertingkat**, **jurnal umum/penyesuaian** + auto-posting dari transaksi, **buku besar**, **trial balance**, **Neraca/Laba Rugi/Arus Kas**, **tutup buku & periode**, **pajak PPN/PPh**, **aset tetap & penyusutan**, saldo awal, laporan per proyek/departemen, export | 10–14 hari |
| 10. Laporan & Migrasi | Laporan laba/rugi, cost control, HPP vs penjualan, aging AP/AR, arus kas per bank, laporan akuntansi komparatif, import data dari 2 xlsx (pure PHP: `maatwebsite/excel` / `phpspreadsheet`) | 5–7 hari |
| 11. Hardening, UAT & Go-live | Audit clean code (Pint, PHPStan, ESLint), audit N+1 & query count, load test, uji per role (Direktur, Manajer, Akuntan, SPV, Admin, Customer), per jenis pengadaan, perbaikan, pelatihan, deploy | 6–9 hari |

Total perkiraan: **±74–100 hari kerja**.

---

## 8B. Library Frontend (npm) — Chart, Timeline, Tabel, UI

| Kebutuhan | Library terpasang | Dipakai untuk |
|---|---|---|
| Chart / grafik | `chart.js` ^4 + `vue-chartjs` ^5 | Dashboard (kas, laba, progres), Cost Control (anggaran vs realisasi), tren biaya, aging AP/AR, komposisi biaya |
| Timeline / Gantt | `frappe-gantt` ^1.4 | Timeline proyek (`Baru`/`Renovasi`) rencana vs realisasi, keterlambatan |
| Tabel data | `@tanstack/vue-table` ^9 | Tabel RAB, material, transaksi, AP/AR, jurnal, COA — sorting, filtering, pagination, column visibility |
| UI kit (shadcn-vue style) | `reka-ui` ^2 (headless, Radix-Vue successor) + `class-variance-authority` + `clsx` + `tailwind-merge` + `lucide-vue-next` + `tw-animate-css` | Button, Input, Select, Dialog, Sheet, Dropdown, Tabs, Badge, Card, Table, Toast, Tooltip, Popover, Command, dll. di `resources/js/components/ui` |
| Notifikasi toast | `vue-sonner` ^2 | Flash message, error/sukses aksi |
| Form & validasi | `vee-validate` ^4 + `zod` ^4 | Validasi form di Vue selaras dengan FormRequest Laravel |
| Date picker | `@vuepic/vue-datepicker` ^14 | Input tanggal (transaksi, termin, timeline, periode) |
| Utilitas | `@vueuse/core`, `axios`, `ziggy-js` | Composable, HTTP, routing |

Catatan:
- Komponen UI shadcn-vue **di-generate/ditempel manual** ke `resources/js/components/ui` (shadcn-vue tidak berupa satu paket; gunakan `shadcn-vue` CLI / salin komponen berbasis `reka-ui`), dengan tema Tailwind v4.
- Grafik & Gantt di-lazy-load per halaman (`defineAsyncComponent`) agar bundle awal tetap ringan.
- Semua tabel besar memakai pagination server-side (Inertia) + `@tanstack/vue-table` untuk interaksi klien; tidak memuat seluruh data sekaligus (hindari N+1 & payload besar).

---

## 9A. Standar Clean Code, Performa (Anti N+1), & Kualitas

### 9A.1 Clean Code (wajib di seluruh kode)
- **Laravel Pint** (`composer lint` / `vendor/bin/pint`) & **PHPStan/Larastan level 6+** (`composer analyse`) wajib lulus di CI; **ESLint + Prettier + vue-tsc** (`npm run lint`, `npm run typecheck`) wajib lulus.
- **Controller tipis**: validasi di FormRequest, logika bisnis di Service/Action, query kompleks di Query/Scope/Repository; controller hanya orchestrate + return Inertia response.
- **Strict types** (`declare(strict_types=1)`) di semua file PHP baru; DTO/Value Object untuk data kompleks; Enum PHP 8.1+ untuk status/tipe (`ProcurementType`, `ProjectStatus`, `RoleName`, `TransactionType`, `InvoiceStatus`).
- **Naming konsisten**: Class PascalCase, method camelCase, tabel snake_case plural, kolom snake_case, route name `modul.aksi` (`projects.index`, `rab.approve`), komponen Vue PascalCase, file halaman `kebab-case`/`Index`/`Create`/`Edit`/`Show`.
- **Tidak ada magic number/string**: konstanta/enum/config; tidak ada query di Blade/Vue; tidak ada `DB::raw` tanpa binding; tidak ada logika duplikat (pakai Service/Composable `usePermission`, `formatRupiah`).
- **Fat model dihindari**: relasi & scope di Eloquent, perhitungan di Service/Calculator yang teruji unit.
- **Komentar hanya untuk "kenapa"**, bukan "apa"; kode harus self-documenting.
- **Ukuran**: fungsi ≤ 30 baris, file ≤ 300 baris (kecuali migration/seed), satu tanggung jawab per kelas.
- **Error handling**: exception domain (`OverBudgetException`, `PeriodClosedException`, `InsufficientStockException`) + flash message jelas; tidak ada `try/catch` kosong; validasi di FormRequest bukan di controller.
- **Frontend**: Composition API `<script setup lang="ts">`, props/emits bertipe, komponen kecil reusable (`RupiahInput`, `DataTable`, `StatusBadge`, `EmptyState`, `ConfirmDialog`), tidak ada `any` tanpa alasan (ESLint rule `@typescript-eslint/no-explicit-any: error`), state server via Inertia `useForm` (bukan duplikasi state), aksesibilitas dasar (label, aria, focus ring).
- **DRY & KISS**: satu sumber kebenaran untuk aturan hitung (`CostControlService`, `JournalService`, dll.), tidak ada perhitungan uang di Vue.

### 9A.2 Performa & Anti N+1 Query (wajib)
- **Eager loading**: semua relasi yang dipakai di listing/detail wajib `with()` / `withCount()` / `withSum()` — **dilarang akses relasi di dalam loop** (N+1). Contoh: `Project::with('outlet:id,name', 'client:id,name')->withCount(['renovasi as renovasi_count', 'pengadaan as pengadaan_count'])->paginate()`.
- **Laravel prevent lazy loading** aktif di non-produksi (`Model::preventLazyLoading(! app()->isProduction())`) dan `Model::preventSilentlyDiscardingAttributes()`; test N+1 memakai `DB::listen` atau **Laravel Query Detector / Telescope** — test gagal bila jumlah query melebihi ambang (mis. listing ≤ 15 query).
- **Laravel strict mode** di `AppServiceProvider`: `Model::shouldBeStrict(! app()->isProduction())`.
- **Pagination / chunking**: semua listing pakai `paginate()` (default 25, max 100); ekspor & import memakai `lazy()`/`chunkById()`; tidak ada `all()`/`get()` tanpa batas pada tabel besar.
- **Kolom selektif**: `select()` hanya kolom yang dibutuhkan; hindari `SELECT *` di laporan berat; relasi terbatas kolom (`outlet:id,name`).
- **Aggregat di database**: gunakan `withSum`, `withCount`, `groupBy` + `sum()` — **jangan** ambil semua baris lalu jumlahkan di PHP untuk listing/dashboard.
- **Index database**: FK & kolom filter/sort (`project_id`, `outlet_id`, `client_id`, `vendor_id`, `cash_account_id`, `budget_item_id`, `material_id`, `date`, `due_date`, `status`, `number` unik, `transfer_group_id`) + composite index untuk query umum (`transactions(project_id, date)`, `vendor_bills(status, due_date)`, `invoices(status, due_date)`, `journal_entry_lines(account_id, journal_entry_id)`).
- **Caching**: dashboard & laporan berat di-cache (`Cache::remember`, TTL 60–300 detik) dengan tag/invalidasi saat transaksi/jurnal berubah; COA & permission di-cache; config/route/view di-cache di produksi (`php artisan optimize`).
- **Queue/Job**: PDF, notifikasi, ekspor, impor, auto-posting massal di queue (bukan di request); `ShouldQueue` untuk side-effect.
- **Frontend**: lazy-load halaman Inertia (sudah via `import.meta.glob`), hindari render besar; `v-memo`/virtual scroll untuk tabel besar (opsional), debounce pencarian 300 ms.
- **Tidak ada query di dalam loop** (`foreach { $model->relation }`) — wajib loop atas data yang sudah eager-loaded atau lakukan query tunggal `whereIn`.
- **Transaksi database** untuk operasi multi-tabel (pembayaran, jurnal, closing) dengan `DB::transaction()`; lock (`lockForUpdate()`) untuk nomor dokumen berurutan & saldo.
- **Idempotent & aman konkurrensi**: nomor invoice/SPK/BAST/jurnal dihasilkan lewat sequence table/lock, bukan `max()+1`; unique constraint di DB.
- **Test performa**: `php artisan test` + test khusus jumlah query (assertQueryCount) untuk endpoint listing utama (outlet, proyek, invoice, keuangan, jurnal, AP/AR).

### 9A.3 Masalah lain yang harus dicegah (checklist)
| Risiko | Pencegahan |
|---|---|
| N+1 query | eager loading wajib, strict mode, test jumlah query, code review checklist |
| Query berat/timeout | index, select kolom, pagination, cache, queue, read dari agregat DB |
| Angka uang salah | integer rupiah, `bcmath`/cast `decimal`, tidak ada float, unit test calculator |
| Race condition nomor dokumen | sequence + `lockForUpdate()` + unique index |
| Data bocor antar role/customer | global scope/policy + `client_id` filter wajib + test RBAC per role |
| Edit jurnal periode tertutup | `PeriodClosedException` + policy + test |
| Debit ≠ kredit | validasi di `JournalService` sebelum posting + DB transaction |
| File/nota hilang | `receipt_path` wajib (kecuali approval), storage privat, backup |
| Overbudget tak terkontrol | guard `budget_item_id` + notifikasi + approval |
| Perubahan data tanpa jejak | audit trail `created_by`/`updated_by`, log aktivitas, soft delete |
| Mass assignment | `$fillable` eksplisit / DTO, `preventSilentlyDiscardingAttributes` |
| XSS di template SPK/BAST | sanitasi HTML (purifier), escape placeholder, whitelist variabel |
| Validasi lemah | FormRequest semua endpoint, rule konsisten, test validasi |
| Duplikasi data (RAB disalin) | satu master RAB, sub-kontrak menunjuk item |
| Error tak terinformasi | exception domain, log terstruktur, Sentry/Log viewer (opsional) |
| Deploy/konfigurasi | `.env.example` lengkap, `php artisan optimize`, CI (lint, analyse, test, build) |

---

## 10. Kebutuhan Non-Fungsional

- **Akurasi**: semua uang integer rupiah (`bigint`/`decimal(18,2)`), tidak ada float.
- **Audit trail**: `created_by`, `updated_by`, soft delete pada data transaksi; riwayat progres; riwayat perubahan role, template, dan rekonsiliasi.
- **Validasi**: FormRequest di semua endpoint; angka progress 0–100, volume/harga ≥ 0; transfer antar akun harus beda akun & saldo cukup (atau warning); SPK/BAST hanya untuk `baru`.
- **Backup**: harian database + file storage; export Excel/PDF.
- **Keamanan**: HTTPS, RBAC + policy per proyek/klien, rate limit login, file bukti/dokumen privat, audit perubahan role, customer hanya bisa akses data `client_id`-nya.
- **Performa**: index `project_id`, `date`, `rab_item_id`, `cash_account_id`, `transfer_group_id`, `vendor_id`; eager loading; laporan berat di cache/queue.
- **Responsif**: bisa diakses dari HP untuk input progres & checklist lapangan (PWA opsional).

---

## 11. Struktur Folder

```
app/Models                  Project, Outlet, RabVersion, RabItem, HppItem, Contract, Vendor,
                            Bank, BankAccount, CashAccount, Transaction, BankReconciliation,
                            Invoice, DocumentTemplate, Spk, Bast, Timeline, TimelineItem,
                            BudgetItem, Material, MaterialTransaction, VendorBill, PurchaseOrder,
                            PettyCash, ProjectClosing, …
app/Http/Controllers         ProjectController, RabController, HppController, FinanceController,
                            BankController, CashAccountController, TransactionController,
                            ReconciliationController, InvoiceController, SpkController,
                            BastController, DocumentTemplateController, TimelineController,
                            CostControlController, MaterialController, VendorBillController,
                            PurchaseOrderController, PettyCashController, DocumentArchiveController, …
app/Models/Accounting       ChartOfAccount, AccountingPeriod, JournalEntry, JournalEntryLine,
                            FixedAsset, DepreciationEntry, Tax, BudgetAccount
app/Services/Accounting     JournalService, AutoPostingService, LedgerService, TrialBalanceService,
                            FinancialReportService, ClosingService, DepreciationService, TaxService
app/Http/Controllers/Accounting  CoaController, JournalController, LedgerController,
                            TrialBalanceController, FinancialReportController, PeriodController,
                            FixedAssetController, TaxController
app/Enums                   ProcurementType, ProjectStatus, RoleName, TransactionType,
                            InvoiceStatus, JournalStatus, BillStatus
app/DTO                     CreateProjectData, JournalEntryData, PaymentData, …
app/Http/Requests           per modul (StoreProjectRequest, StoreRabItemRequest, …)
app/Exceptions              OverBudgetException, PeriodClosedException, InsufficientStockException
app/Queries                 ProjectDashboardQuery, OutletStatisticsQuery, CostControlQuery, AgingQuery
app/Services                RabCalculator, ProgressCalculator, CashflowService,
                            CashAccountService, BankReconciliationService, InvoiceService,
                            DocumentTemplateService, SpkService, BastService, TimelineService,
                            CostControlService, MaterialService, PayableService, ReceivableService,
                            CashBridgeService, ProjectClosingService
app/Policies                ProjectPolicy, InvoicePolicy, TransactionPolicy, RabPolicy,
                            BankPolicy, SpkPolicy, BastPolicy, TemplatePolicy,
                            VendorBillPolicy, MaterialPolicy, JournalPolicy, AccountingPeriodPolicy
app/Http/Middleware         RoleMiddleware, EnsureProjectAccess, ScopeCustomer, EnsureProcurementType
database/migrations         tabel sesuai bagian 5 + 3A + RBAC + bank/kas + template/SPK/BAST + timeline
database/seeders            RolePermissionSeeder (6 role), CategorySeeder, BankSeeder, CoaSeeder,
                            CashAccountSeeder, ProjectSeeder (3 outlet), UserSeeder,
                            DocumentTemplateSeeder (SPK & BAST default)
resources/js/pages          Outlets/, Projects/, Rab/, Hpp/, Finance/, Banks/, CashAccounts/,
                            Invoices/, Progress/, Timelines/, Spk/, Bast/, Templates/,
                            CostControl/, Materials/, Payables/, Receivables/, PettyCash/,
                            Archives/, Accounting/{Coa,Journals,Ledger,TrialBalance,Reports,Periods,
                            FixedAssets,Taxes,OpeningBalance}, Checklists/, Users/, Roles/
resources/js/components     ui/ (shadcn-vue) + domain components (RupiahInput, ProgressBar,
                            DynamicTemplateEditor, GanttChart, …)
resources/js/lib            permissions.ts (helper `can()` dari shared props)
routes/web.php              route resource per modul + middleware role/permission
tests/Feature               per modul: RAB/HPP, Progress, Timeline, Finance, Bank/Kas, Invoice,
                            SPK/BAST (template), RBAC
app/Console/Commands        ImportSpreadsheetCommand (pure PHP, xlsx → DB)
```

---

## 12. Pengujian

- **Feature test** (PHPUnit, `php artisan test` / `composer test`): hitung bobot RAB, progress total, saldo kas, termin invoice, fee/margin, policy akses.
- **RBAC test**: 6 role × matriks permission — pastikan Customer hanya lihat `client_id`-nya, SPV hanya proyek yang ditugaskan, Admin tidak bisa lihat margin/approve RAB/kelola Master Bank, SPV tidak bisa approve invoice, hanya Direktur yang bisa approve RAB & invoice.
- **Keuangan & Kas test**: saldo per akun (opening + masuk − keluar ± transfer), transfer antar akun tidak mengubah total konsolidasi, rekonsiliasi selisih, transaksi multi-proyek dialokasikan, saldo proyek = Σ masuk − Σ keluar.
- **Modul per jenis pengadaan test**: `Pengadaan` memakai HPP dan menolak SPK/BAST/progres; `Renovasi` menolak SPK/BAST; `Baru` menerima semua modul.
- **Template SPK/BAST test**: placeholder terisi benar dari vendor/kontrak/RAB/termin; nomor dokumen unik; template versi lama tidak berubah; SPK/BAST tidak bisa dibuat untuk `renovasi`/`pengadaan`.
- **Cost Control test**: anggaran vs komitmen vs realisasi per kategori & item; deteksi overbudget; biaya langsung vs overhead; proyeksi laba berjalan; laporan "Kemanakah uangnya" balance; gate penutupan proyek (AP belum lunas / komitmen belum tertagih).
- **Material & AP/AR test**: qty material dibeli vs RAB memicu peringatan/blokir; request material butuh approval; vendor_bills aging & status overdue; invoices AR aging; pembayaran AP mengurangi sisa; petty cash saldo.
- **Arsip nota test**: transaksi tanpa `receipt_path` ditolak (atau butuh approval alasan); pencarian arsip per proyek/kategori/tanggal/supplier.
- **Query count / N+1 test**: endpoint listing utama (outlet, proyek, invoice, keuangan, jurnal, AP/AR) diuji dengan `DB::listen`/query counter — gagal bila melebihi ambang query; strict mode `preventLazyLoading` aktif di test.
- **Static analysis & lint**: `composer analyse` (PHPStan/Larastan), `composer lint` (Pint), `npm run lint`, `npm run typecheck` wajib hijau di CI.
- **Akuntansi test**: debit = kredit tiap jurnal; auto-posting transaksi menghasilkan jurnal benar; saldo buku besar = Σ jurnal; trial balance seimbang; Neraca Aset = Kewajiban + Ekuitas; Laba rugi = perubahan ekuitas; tutup buku mengunci periode & membuat jurnal penutup; penyusutan garis lurus; hapus/edit jurnal periode closed ditolak; RBAC Akuntan (bisa jurnal, tidak bisa approve RAB).
- **Unit test**: calculator services (kasus Karawang: 592.484.000; termin 50/30/20; vendor 295.718.080; margin 3%); HPP & timeline deviation.
- **UAT** dengan data 3 outlet `Baru` + minimal 1 `Renovasi` + 1 `Pengadaan`; uji login sebagai 6 role; rekonsiliasi angka terhadap spreadsheet sumber; uji transfer & rekonsiliasi bank; uji terbit SPK & BAST dari template.
- Perintah: `php artisan test`, `npm run build`, `npm run lint`.

---

## 13. Pertanyaan Terbuka (perlu konfirmasi pemilik)

1. Fee MSC yang benar: 10% (RAB ALL), 3% (VENDOR, keuangan), atau per proyek (3% Karawang/Bandung, 5% Karang Ploso)?
2. Skema termin pelanggan resmi: 50/30/20 atau 50/30/15/5?
3. Nilai RAB Karawang yang dipakai acuan: 592.484.000 atau 588.284.000 (item tambahan 4,2 jt)?
4. Apakah biaya ke Bandung (tiket, penginapan) dialokasikan ke proyek Bandung atau tetap beban Kantor?
5. Daftar lengkap user untuk tiap role (Direktur, Manajer, SPV, Admin, Customer), sumber data Customer (apakah login customer = user terpisah per klien PT ASR?), serta vendor master yang valid.
6. Apakah perlu impor riwayat transaksi & progress yang sudah ada ke sistem baru, atau mulai dari nol per periode?
7. Aturan khusus pengadaan **Renovasi**: apakah termin pembayaran, fee/margin, dan format checklist mengikuti `Baru` atau punya skema sendiri? Apakah 1 outlet boleh punya banyak proyek Renovasi berjalan bersamaan?
8. Outlet Babat / GFI: termasuk pengadaan `Baru` / `Renovasi` / `Pengadaan`, dan apakah sudah punya RAB/HPP?
9. **Pengadaan (HPP)**: apakah HPP = harga beli dari vendor lalu dijual ke klien dengan margin (%)? Bagaimana skema invoice & termnya? Apakah perlu SPK/BAST untuk pengadaan?
10. **Template SPK & BAST**: minta file/link contoh SPK & BAST yang dipakai sekarang (format kop surat, isi, TTD) agar template default bisa dibuat persis; siapa yang berwenang menandatangani (Direktur? Manajer?).
11. **Timeline**: apakah perlu Gantt view, atau cukup daftar milestone + tanggal? Apakah timeline dibuat otomatis dari item RAB (durasi per item) atau input manual?
12. **Master Bank**: daftar bank & rekening yang dipakai (BCA/BRI/Mandiri/BNI + nomor rekening, atas nama, peruntukan masing-masing), bank mana untuk operasional proyek vs giro, serta apakah ada kas tunai / e-wallet yang perlu dicatat.
13. Apakah setiap transaksi **wajib** menunjuk satu akun kas/bank, dan apakah transfer antar rekening perlu persetujuan Direktur/Manajer.
14. **Cost Control**: apakah setiap transaksi belanja wajib dipetakan ke item RAB/HPP (`budget_item_id`), dan siapa yang boleh menyetujui transaksi saat sudah overbudget (Manajer/Direktur)?
15. **Material**: daftar material & satuan yang dipakai (nama, kategori, satuan), apakah pembelian material harus selalu dari request lapangan, dan berapa toleransi over-RAB sebelum diblokir (0% atau mis. 5%)?
16. **Hutang/Piutang & PO**: apakah perlu PO terpisah dari kontrak untuk pembelian material? Bagaimana termin standar hutang supplier (TOP) dan apakah ada retensi/cadangan masa pemeliharaan (mis. 5%)?
17. **Kas kecil**: apakah perlu kas kecil per proyek atau cukup satu per kantor, dan berapa limit per transaksi/limit saldo?
18. **Akuntansi/Accurate**: apakah perlu migrasi COA & saldo awal dari Accurate yang sekarang dipakai? Minta daftar akun (COA) existing, kebijakan PPN/PPh, metode penyusutan, dan periode tutup buku yang berlaku.
19. Apakah pembukuan dilakukan untuk **satu entitas (PT MSC)** saja atau multi-entitas? Apakah perlu approval berjenjang untuk jurnal/tutup buku?
20. **Laba/rugi**: apakah laporan laba/rugi memakai basis akrual (biaya diakui saat komitmen/AP) atau kas, dan apakah overhead kantor dibebankan ke proyek (persentase/alokasi) atau terpisah?

---

## 14. Definisi Selesai (MVP)

- Outlet & jenis pengadaan (`Baru` / `Renovasi` / `Pengadaan`) menjadi dasar seluruh data; tiap jenis hanya menampilkan modul sesuai matriks bagian 0.
- Minimal 3 outlet `Baru` terinput lengkap dengan RAB, bobot, progres, timeline, dan rekap kategori yang cocok dengan spreadsheet (setelah koreksi temuan A1/A2), plus 1 contoh proyek `Renovasi` dan 1 contoh `Pengadaan` untuk memvalidasi alur.
- **Grid/List Outlet** menampilkan identitas & lokasi lengkap tiap outlet + record berulang (**Renovasi: N×**, **Pengadaan: N×**, **Baru: N×**); detail outlet menampilkan gabungan proyek `Baru`, `Renovasi`, dan `Pengadaan` miliknya beserta riwayatnya.
- Buku kas per proyek berjalan dengan kategori tetap; rekap bulanan & saldo otomatis.
- **Master Bank & Manajemen Kas** berjalan: rekening per bank, akun kas/bank, saldo per akun & konsolidasi otomatis, transaksi memilih akun, transfer antar akun, rekonsiliasi bank.
- **SPK & BAST** (`Baru`) bisa diterbitkan dari **template dinamis** — data vendor/mitra, anggaran/RAB, termin, tanggal terisi otomatis; nomor otomatis; TTD & arsip dokumen.
- **Timeline** (`Baru`/`Renovasi`) menampilkan rencana vs realisasi & keterlambatan.
- Invoice bisa dibuat & dicetak dari RAB/HPP dengan nomor otomatis dan status pembayaran.
- Checklist pemeriksaan & evaluasi kendala berfungsi.
- **RBAC 6 role (Direktur, Manajer, Akuntan, SPV, Admin, Customer)** berjalan: menu & halaman tampil sesuai role, policy/scope data benar, Customer hanya melihat data miliknya.
- **Pengendalian Biaya (Cost Control)** berjalan realtime: anggaran vs komitmen vs realisasi per kategori & item, biaya langsung (bahan/upah/alat/subkon) + overhead, proyeksi laba berjalan, alert overbudget, laporan "Kemanakah uangnya?".
- **Material Control** mencatat qty material per item (RAB vs dibeli vs terpakai vs sisa) dengan peringatan over-RAB; request material lapangan tercatat & disetujui.
- **Hutang Supplier (AP)** dan **Piutang Klien (AR)** tampil realtime dengan jatuh tempo, sisa, status & aging; tagihan supplier dari kontrak/PO wajib tercatat sebelum proyek ditutup.
- **Kas kecil** & **arsip nota terpusat** berjalan; semua pengeluaran kecil tercatat.
- **Modul Akuntansi** berjalan: COA, jurnal otomatis & manual (debit=kredit), buku besar, trial balance, Neraca, Laba Rugi, Arus Kas, tutup buku periode, pajak, aset tetap & penyusutan; laporan per proyek; role **Akuntan** dapat mengelola pembukuan tanpa akses approve RAB.
- Semua test hijau (termasuk test RBAC, kas/bank, template SPK/BAST, cost control, material, AP/AR), build Vite sukses, aplikasi bisa diakses dengan role yang sesuai.
