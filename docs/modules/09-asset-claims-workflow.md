# 🛡️ Modul 09: Klaim Insiden Aset & Data Governance

> **Status Modul:** `Production / Stable (v1.2.0)`  
> **Diperkenalkan Sejak:** `v1.0.0` (18 November 2026)  
> **Pembaruan Terakhir:** `v1.2.0` (25 November 2026)  
> **Ruang Lingkup:** Insiden Kerusakan/Kehilangan Aset, Klaim Asuransi, Approval Dinamis Multi-Level, Email Signed-URL Approval, Shield RBAC, Live Preview, Proteksi Audit Trail, Ekspor PDF BAP & Excel

---

## 🕒 Jejak Evolusi Modul (Module Version History)

- **v1.0.0 (2026-11-18):**
  - *Initial Production Release:* Peluncuran penuh modul klaim insiden aset untuk proses reimbursement asuransi (`ClaimResource`).
  - Implementasi **Dynamic Approval Engine v2**: `ClaimObserver` yang otomatis menduplikasi urutan approver dari tabel `workflow_configs` ke tabel `claim_approvals` per lokasi plant.
  - Fitur **Live Approval Preview**: evaluasi reaktif daftar nama approver secara real-time saat plant dipilih pada formulir pembuatan tiket klaim baru.
  - Aturan validasi pencegahan pembuatan tiket jika alur approval plant belum dikonfigurasi.
  - Penerapan metode terenkapsulasi pada model `Claim`: `approve()`, `reject()`, `currentStepOrder()`, `isUserCurrentApprover()`, dan `canBeEdited()`.
  - Fitur **Immutability Data Transaksi**: penonaktifan tombol edit dan proteksi akses URL (`403 Forbidden`) begitu ada approver yang memberikan persetujuan.
  - Proteksi berkas lampiran fisik pada level Form Repeater dan Model Hook `static::deleting`.
  - Prioritas tampilan kueri: dokumen yang sedang menunggu giliran approval dari pengguna yang sedang login otomatis tampil di baris teratas.
  - Ekspor dokumen resmi berstandar arsip fisik Berita Acara (PDF A4 Portrait) dengan stempel pengesahan digital dan rekapitulasi data Excel via `ClaimExport`.
- **v1.2.0 (2026-11-25):**
  - **Email-Based Quick Approval via Signed URLs:** Penambahan `ClaimNotificationService`, Mailable (`ClaimApprovalRequestMail` dengan Signed URL berlaku 30 hari & `ClaimStatusNotificationMail`), `ClaimApprovalController` dengan middleware `signed` dan *idempotency/sequential guard*, serta tampilan respon web (`claims/approval_result.blade.php` & `claims/approval_reject_form.blade.php`).
  - **Sinkronisasi Trigger Dua Arah:** Otomasi email di `ClaimObserver::created` (Step 1) maupun pada tombol Approve/Reject di panel web `ClaimResource`.
  - **Integrasi Filament Shield RBAC:** Implementasi `HasShieldPermissions` + `getPermissionPrefixes()` pada `ClaimResource` & `WorkflowConfigResource`, serta pendaftaran `ClaimPolicy` & `WorkflowConfigPolicy` di `AuthServiceProvider`.

---

## 🎯 1. Ringkasan Bisnis & Use Case

Ketika aset fisik perusahaan mengalami kerusakan parah akibat kecelakaan kerja, bencana, atau hilang akibat pencurian, perusahaan memerlukan proses investigasi formal untuk klaim ganti rugi asuransi:

1. **Pencatatan Insiden Terperinci:** Mencatat tanggal kejadian, kronologi lengkap, latar belakang, serta estimasi kerugian finansial.
2. **Koleksi Bukti Fisik Valid:** Mengunggah foto kondisi kerusakan fisik, Berita Acara Pemeriksaan (BAP) kepolisian/internal, dan faktur perbaikan sebagai bukti klaim asuransi yang sah.
3. **Persetujuan Bertingkat Otomatis:** Otorisasi harus melalui pimpinan unit kerja (Supervisor $\rightarrow$ Factory Manager $\rightarrow$ Asuransi/Direksi) sesuai hierarki pabrik terkait.
4. **Integritas & Kepatuhan Hukum:** Setelah diverifikasi oleh salah satu pimpinan, dokumen tidak boleh diubah atau dihapus oleh pembuat tiket untuk mencegah manipulasi data klaim (*anti-fraud*).

---

## 🗄️ 2. Skema Basis Data & Relasi (ERD)

```mermaid
erDiagram
    PLANTS ||--o{ CLAIMS : "incident location"
    ASSETS ||--o{ CLAIMS : "damaged/lost asset"
    USERS ||--o{ CLAIMS : "submitted by"
    CLAIMS ||--o{ CLAIM_ATTACHMENTS : "evidence files"
    CLAIMS ||--o{ CLAIM_APPROVALS : "approval track"
    USERS ||--o{ CLAIM_APPROVALS : "approver"
    PLANTS ||--o{ WORKFLOW_CONFIGS : "defines steps"
    USERS ||--o{ WORKFLOW_CONFIGS : "assigned approver"

    CLAIMS {
        bigint id PK
        string ticket_number "Auto Ticket: 001/CLM/J302/09/2026"
        bigint plant_id FK
        bigint asset_id FK
        enum incident_type "rusak / hilang"
        datetime tgl_kejadian "Accident Timestamp"
        decimal estimasi_kerugian "Financial Loss Amount"
        text latar_belakang "Incident Background"
        text kronologi "Step-by-step Chronology"
        enum status "pending / approved / rejected"
        bigint created_by_user_id FK
        datetime deleted_at
    }

    CLAIM_ATTACHMENTS {
        bigint id PK
        bigint claim_id FK
        string nama_file_asli "Original Filename"
        string file_path "Storage Path"
        string keterangan
    }

    CLAIM_APPROVALS {
        bigint id PK
        bigint claim_id FK
        bigint user_id FK "Approver"
        integer step_order "1, 2, 3..."
        enum status "pending / approved / rejected"
        timestamp action_at
        text catatan
    }

    WORKFLOW_CONFIGS {
        bigint id PK
        bigint plant_id FK
        integer step_order "Step Sequence"
        bigint user_id FK "Designated Approver"
    }
```

---

## 💻 3. Implementasi Model Eloquent & Metode Enkapsulasi

Logika verifikasi dan persetujuan dienkapsulasi langsung di dalam Model [`Claim.php`](file:///home/netcom/apps/app/Models/Claim.php):

```php
// Menentukan nomor urut approval yang sedang aktif menunggu tindakan
public function currentStepOrder(): ?int
{
    return $this->approvals()
        ->where('status', 'pending')
        ->orderBy('step_order', 'asc')
        ->value('step_order');
}

// Memverifikasi apakah user yang login berhak melakukan approval pada giliran saat ini
public function isUserCurrentApprover(User $user): bool
{
    $currentStep = $this->currentStepOrder();
    if ($currentStep === null) {
        return false;
    }

    return $this->approvals()
        ->where('status', 'pending')
        ->where('step_order', $currentStep)
        ->where('user_id', $user->id)
        ->exists();
}

// Menjalankan persetujuan dan melanjutkan status ke langkah berikutnya
public function approve(int $currentStep, int $userId, ?string $catatan = null): bool
{
    $approval = $this->approvals()
        ->where('step_order', $currentStep)
        ->where('user_id', $userId)
        ->where('status', 'pending')
        ->first();

    if (!$approval) {
        throw new \Exception("Step approval tidak ditemukan atau sudah diproses.");
    }

    $approval->update([
        'status'    => 'approved',
        'action_at' => now(),
        'catatan'   => $catatan,
    ]);

    $hasPending = $this->approvals()->where('status', 'pending')->exists();
    if (!$hasPending) {
        $this->update(['status' => 'approved']);
    }

    return true;
}

// Mengunci dokumen jika sudah selesai atau sudah ada persetujuan
public function canBeEdited(): bool
{
    return $this->status === 'pending' && ! $this->hasAnyApproval();
}
```

---

## 🖥️ 4. Antarmuka Pengguna & Fitur Unggulan Filament

| Fitur | Implementasi Teknis | Keuntungan Bisnis |
| :--- | :--- | :--- |
| **Live Approval Preview** | Form `Select::make('plant_id')->live()->afterStateUpdated(...)` membaca tabel `WorkflowConfig` | Pembuat klaim langsung mengetahui siapa saja pejabat yang akan memverifikasi tiketnya sebelum dokumen disimpan. |
| **Proteksi URL Edit** | Validasi `authorize('update')` di `EditClaim.php` memanggil `$this->getRecord()->canBeEdited()` | Pengguna tidak dapat memanipulasi parameter URL browser untuk mengubah dokumen yang sedang di-review. |
| **Prioritas Baris Kueri** | `getEloquentQuery()` memprioritaskan dokumen dengan `pending_for_me` di posisi paling atas | Approver dapat langsung melihat pekerjaan prioritas tanpa harus mencari manual di halaman tabel. |
| **Thumbnail & Tab Baru** | Komponen custom HTML view di kolom tabel dengan efek CSS zoom dan badge file | Mempercepat verifikasi bukti fisik tanpa harus membuka satu per satu halaman edit klaim. |
| **Cetak BAP Resmi (PDF)** | Template [`claim-document.blade.php`](file:///home/netcom/apps/resources/views/pdf/claim-document.blade.php) berorientasi A4 Portrait | Menghasilkan berkas cetak fisik formal lengkap dengan stempel digital untuk klaim ke pihak asuransi. |
| **Rekapitulasi Excel** | Class [`ClaimExport.php`](file:///home/netcom/apps/app/Exports/ClaimExport.php) dengan styling Auto-Size | Memudahkan tim Accounting menganalisis total kerugian finansial per periode. |
| **Email Quick Approval (`v1.2.0`)** | [`ClaimNotificationService.php`](file:///home/netcom/apps/app/Services/ClaimNotificationService.php), [`ClaimApprovalRequestMail.php`](file:///home/netcom/apps/app/Mail/ClaimApprovalRequestMail.php), [`ClaimApprovalController.php`](file:///home/netcom/apps/app/Http/Controllers/ClaimApprovalController.php) | Memungkinkan approver menyetujui atau menolak klaim langsung dari email via *Temporary Signed URL* (berlaku 30 hari) tanpa harus login manual. |
| **Shield RBAC (`v1.2.0`)** | `HasShieldPermissions` pada `ClaimResource` & `WorkflowConfigResource`, serta [`ClaimPolicy.php`](file:///home/netcom/apps/app/Policies/ClaimPolicy.php) & [`WorkflowConfigPolicy.php`](file:///home/netcom/apps/app/Policies/WorkflowConfigPolicy.php) | Mengontrol hak akses granular (`view`, `create`, `update`, `delete`, `restore`, `force_delete`) melalui menu *Shield / Roles*. |

---

## 🔄 5. Alur Kerja Klaim & Approval Dinamis

```mermaid
flowchart TD
    A[Staff Membuat Tiket Klaim] --> B[Pilih Plant: Sistem Menampilkan Live Preview Approver]
    B --> C{Plant Memiliki Approver?}
    C -- Tidak Ada --> D[Blokir Submit: Munculkan Pesan Error & Link Konfigurasi]
    C -- Ada --> E[Submit Form Klaim]
    E --> F[ClaimObserver Menyalin WorkflowConfig ke ClaimApproval & Kirim Email Step 1]
    F --> G[Tiket Berstatus: Pending]
    G --> H[Approver Tingkat 1 Review via Web / Signed URL Email & Approve]
    H --> I[Dokumen Terkunci Secara Immutability]
    I --> J{Ada Step Berikutnya?}
    J -- Ada --> K[ClaimNotificationService Kirim Email ke Approver Berikutnya]
    K --> J
    J -- Tidak (Selesai) --> L[Status Tiket: APPROVED & Kirim Notifikasi ke Pembuat Tiket]
    L --> M[Export Berita Acara Resmi PDF & Kirim ke Asuransi]
```

---

## 🛠️ 6. Troubleshooting & Best Practices

| Masalah yang Sering Muncul | Penyebab Teknis | Solusi / Cara Mengatasi |
| :--- | :--- | :--- |
| Form pembuatan tiket klaim ditolak saat simpan | Plant yang dipilih belum memiliki konfigurasi approver di tabel `workflow_configs` | Buka menu **Workflow Config**, tambahkan urutan user approver untuk plant tersebut. |
| Tombol Edit tidak muncul di baris tabel | Dokumen klaim sudah disetujui minimal oleh satu level approver | Ini adalah fitur keamanan sistem (*by design*). Dokumen yang sudah disetujui tidak boleh diubah isinya. |
| Lampiran PDF / Gambar tidak terbuka saat diklik | Symlink direktori storage terputus | Jalankan perintah terminal: `php artisan storage:link`. |
| Format angka estimasi kerugian tampil dengan `.00` | Format number format lama belum disesuaikan | Sistem sudah menggunakan `number_format($claim->estimasi_kerugian, 0, ',', '.')` untuk menghasilkan format bersih tanpa desimal (contoh: `Rp 2.000.000`). |
| Link approval email mengembalikan `403 Invalid Signature` | Link sudah melewati masa berlaku (30 hari) atau parameter URL termodifikasi | Minta approver login langsung ke panel `/admin/claims` untuk memproses tiket secara manual. |
| Role Shield tidak memunculkan permission modul Klaim | Command generate Shield belum dijalankan setelah update | Jalankan `php artisan shield:generate --resource=ClaimResource,WorkflowConfigResource` di terminal. |
