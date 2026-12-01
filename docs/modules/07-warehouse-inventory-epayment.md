# 📦 Modul 07: Manajemen Stok Gudang IT *(E-Payment Retired v1.1.0)*

> **Status Modul:** `Production / Stable`  
> **Diperkenalkan Sejak:** `v0.5.0` (27 Agustus 2025)  
> **Pembaruan Terakhir:** `v1.2.1` (25 November 2026)  
> **Ruang Lingkup:** Persediaan Gudang (Sparepart/Consumable), Transaksi In/Out, Stock Opname Fisik, Database View Saldo Real-time & Ekspor Excel *(Sub-modul E-Payment dihapus pada v1.1.0)*

---

## 🕒 Jejak Evolusi Modul (Module Version History)

- **v0.5.0 (2025-08-27):**
  - Rilis perdana modul pergudangan IT: tabel `transaksi_in_outs` untuk pencatatan penerimaan dan pengeluaran barang.
  - Pembuatan fitur stock opname `stock_adjustments` untuk koreksi selisih fisik vs sistem.
  - Implementasi MySQL Database View `view_stocks` untuk kalkulasi saldo berjalan secara real-time.
  - Penerapan isolasi data multi-cabang dengan menambahkan kolom `plant_id` pada transaksi in/out, adjustment, dan view stock.
  - Rilis modul verifikasi pembayaran vendor `epayments` (pencocokan PO, Surat Jalan, Good Receipt, MIRO SAP, dan Invoice).
- **v1.1.0 (2026-11-19):**
  - *Feature Retirement:* Penghapusan penuh sub-modul `EpaymentResource`, `EpaymentImport`, `EpaymentPolicy`, rute `/import-epayment`, serta penambahan migrasi `2026_11_19_104124_drop_epayments_table.php`.
- **v1.2.1 (2026-11-25):**
  - Perbaikan definisi MySQL View `view_stocks` menggunakan `SQL SECURITY INVOKER` dan kolom virtual `CONCAT(t.barang_id, '-', t.plant_id) AS id` (`2026_11_25_144700_fix_view_stocks_definer.php` & `2026_11_25_145500_add_id_to_view_stocks.php`).
  - Penyesuaian `$primaryKey = 'id'` (`string`) pada [`ViewStock.php`](file:///home/netcom/apps/app/Models/ViewStock.php) serta [`ListViewStocks.php`](file:///home/netcom/apps/app/Filament/Resources/ViewStockResource/Pages/ListViewStocks.php).
  - Penambahan tombol header `Export Excel (Semua)` dan perbaikan bulk action `Export Excel (Terpilih)` pada `ViewStockResource` via [`ViewStockExport.php`](file:///home/netcom/apps/app/Exports/ViewStockExport.php) (`ShouldAutoSize`).

---

## 🎯 1. Ringkasan Bisnis & Use Case

Departemen IT dan logistik pabrik mengelola banyak barang consumable (tinta printer, kabel LAN, SSD, RAM, mouse) yang keluar masuk setiap hari. Modul ini bertujuan:

1. **Pengendalian Barang Masuk & Keluar (`TransaksiInOut`):** Setiap barang yang masuk dari vendor atau diserahkan ke pengguna dicatat kuantitasnya, kondisi fisiknya, serta persetujuan serah terima.
2. **Koreksi Stock Opname (`StockAdjustment`):** Saat audit fisik bulanan menemukan selisih antara stok sistem dengan fisik di rak gudang, admin dapat melakukan adjustment penambahan (*surplus*) atau pengurangan (*damaged/lost*) disertai alasan audit.
3. **Monitoring Saldo Real-Time & Ekspor Excel (`ViewStock`):** Menampilkan sisa persediaan di masing-masing pabrik tanpa perlu menghitung query agregat lambat di sisi aplikasi, lengkap dengan aksi `Export Excel (Semua)` dan bulk action `Export Excel (Terpilih)`.
4. **~~Verifikasi E-Payment Vendor (`Epayment`)~~ *(Removed in v1.1.0)*:** Sub-modul pencocokan faktur tagihan supplier telah dipensiunkan dan dihapus pada rilis `v1.1.0`.

---

## 🗄️ 2. Skema Basis Data & Database View

```mermaid
erDiagram
    PLANTS ||--o{ TRANSAKSI_IN_OUTS : "stores transactions"
    KATEGORIS ||--o{ TRANSAKSI_IN_OUTS : "item category"
    KARYAWANS ||--o{ TRANSAKSI_IN_OUTS : "receives item"
    USERS ||--o{ TRANSAKSI_IN_OUTS : "issued by"
    PLANTS ||--o{ STOCK_ADJUSTMENTS : "site audit"
    KATEGORIS ||--o{ STOCK_ADJUSTMENTS : "adjusted item"
    VIEW_STOCKS }o--|| KATEGORIS : "summarizes"
    VIEW_STOCKS }o--|| PLANTS : "summarizes per plant"

    TRANSAKSI_IN_OUTS {
        bigint id PK
        bigint barang_id FK "Points to Kategoris (is_barang=1)"
        bigint plant_id FK
        bigint karyawan_id FK
        bigint user_id FK
        string jenis_transaksi "masuk / keluar"
        integer qty
        date tgl_pengajuan
        date tgl_diterima
        string status_pengajuan "draft / selesai / batal"
        string kondisi_barang "Baik / Rusak"
        text catatan
        datetime deleted_at
    }

    STOCK_ADJUSTMENTS {
        bigint id PK
        bigint barang_id FK
        bigint plant_id FK
        bigint user_id FK
        date tanggal
        integer jumlah_penyesuaian
        string tipe "penambahan / pengurangan"
        text alasan
        datetime deleted_at
    }

    VIEW_STOCKS {
        string id PK "Virtual Key: CONCAT(barang_id, '-', plant_id)"
        bigint barang_id FK
        bigint plant_id FK
        decimal total_masuk "In + Adjustment Tambah"
        decimal total_keluar "Out + Adjustment Kurang"
    }
```

> **Catatan:** Tabel `epayments` telah dihapus melalui migrasi [`2026_11_19_104124_drop_epayments_table.php`](file:///home/netcom/apps/database/migrations/2026_11_19_104124_drop_epayments_table.php) pada rilis `v1.1.0`.

---

## 💻 3. Implementasi MySQL View & Perhitungan Stok

Saldo stok tidak disimpan sebagai kolom statis untuk menghindari inkonsistensi data akibat pembatalan atau revisi transaksi. Sebaliknya, saldo dihitung secara reaktif oleh database server melalui view [`view_stocks`](file:///home/netcom/apps/database/migrations/2026_11_25_145500_add_id_to_view_stocks.php):

$$\text{Total Masuk} = \sum(\text{Transaksi Masuk}) + \sum(\text{Adjustment Penambahan})$$

$$\text{Total Keluar} = \sum(\text{Transaksi Keluar}) + \sum(\text{Adjustment Pengurangan})$$

$$\text{Stok Tersedia} = \text{Total Masuk} - \text{Total Keluar}$$

Cuplikan DDL View (`v1.2.1`):
```sql
CREATE OR REPLACE SQL SECURITY INVOKER VIEW view_stocks AS
SELECT
    CONCAT(t.barang_id, '-', t.plant_id) AS id,
    t.barang_id,
    t.plant_id,
    COALESCE(t_masuk, 0) + COALESCE(sa_tambah, 0) AS total_masuk,
    COALESCE(t_keluar, 0) + COALESCE(sa_kurang, 0) AS total_keluar
FROM (
    SELECT barang_id, plant_id FROM transaksi_in_outs
    UNION
    SELECT barang_id, plant_id FROM stock_adjustments
) AS t
...
```

---

## 🖥️ 4. Antarmuka Pengguna & Filament Resources

| Resource Class | Navigasi Panel | Fitur Utama |
| :--- | :--- | :--- |
| [`TransaksiInOutResource.php`](file:///home/netcom/apps/app/Filament/Resources/TransaksiInOutResource.php) | *Stock Group* | Input transaksi mutasi gudang masuk/keluar, penerima barang, status verifikasi |
| [`StockAdjustmentResource.php`](file:///home/netcom/apps/app/Filament/Resources/StockAdjustmentResource.php) | *Stock Group* | Form stock opname untuk menyeimbangkan stok fisik dengan sistem |
| [`ViewStockResource.php`](file:///home/netcom/apps/app/Filament/Resources/ViewStockResource.php) | *Stock Group* | Dashboard rekapitulasi persediaan real-time, filter plant/barang, serta ekspor Excel (`Export Excel (Semua)` & `Export Excel (Terpilih)` via `ViewStockExport`) |
| ~~`EpaymentResource`~~ | *Removed (v1.1.0)* | Dihapus permanen pada rilis `v1.1.0` |

---

## 🛠️ 5. Troubleshooting & Best Practices

| Masalah yang Sering Muncul | Penyebab Teknis | Solusi / Cara Mengatasi |
| :--- | :--- | :--- |
| Saldo di `ViewStock` tidak bertambah setelah barang masuk | Status pengajuan pada `TransaksiInOut` masih berstatus `draft` | Hanya transaksi dengan `status_pengajuan = 'selesai'` yang dihitung oleh view stok. Pastikan staf gudang menyelesaikan transaksi. |
| Error `1449 The user specified as a definer ('sail'@'%') does not exist` | View dibuat dengan definer user lama yang tidak ada di server MySQL aktif | Pastikan migrasi [`2026_11_25_144700_fix_view_stocks_definer.php`](file:///home/netcom/apps/database/migrations/2026_11_25_144700_fix_view_stocks_definer.php) / [`2026_11_25_145500_add_id_to_view_stocks.php`](file:///home/netcom/apps/database/migrations/2026_11_25_145500_add_id_to_view_stocks.php) (`SQL SECURITY INVOKER`) sudah dijalankan via `php artisan migrate`. |
| Error `1054 Unknown column 'view_stocks.' in 'where clause'` saat Bulk Action Export | `$primaryKey` pada `ViewStock` bernilai `null` atau view tidak memiliki kolom `id` | Pastikan view `view_stocks` memiliki kolom virtual `CONCAT(t.barang_id, '-', t.plant_id) AS id` dan model `ViewStock` menggunakan `protected $primaryKey = 'id';` (`$keyType = 'string'`). |
