# PANDUAN PENJELASAN ERD & LRS — APLIKASI BUBEE
**Dokumentasi Resmi Perancangan Basis Data (`bubee_db` — MySQL, Normalisasi 3NF)**

Dokumen ini disusun sebagai acuan resmi presentasi, ujian sidang, maupun tinjauan teknis atas rancangan basis data **Aplikasi Bubee** setelah penambahan fitur **Portal Staff Gudang**, **Sistem 2 Kantong Stok (`stok_gudang` vs `stok` katalog)**, **Notifikasi Real-Time Dalam Aplikasi**, serta **Alur 4 Tahap Kedatangan Barang (Blind Count, ACC Admin & Minta Hitung Ulang)**.

---

## 1. Daftar File Dokumentasi Terbaru

Seluruh file terbaru tersimpan di folder `DOKUMENTASI_ERD_LRS\`:

| No | Nama File | Fungsi & Peruntukan |
| :---: | :--- | :--- |
| 1 | `ERD_BUBEE_NOTASI_CHEN_RAPI.html` / `.png` / `.pdf` | **ERD Konseptual (Notasi Chen Klasik)** — 13 Entitas Utama, 15 Relasi kata kerja Bahasa Indonesia, tanpa Foreign Key, nol garis bersilangan. |
| 2 | `LRS_BUBEE_RINGKAS.html` / `.png` / `.pdf` | **LRS Ringkas Presentasi (13 Tabel Inti, 24 FK)** — Cocok untuk slide presentasi; selaras 1-ke-1 dengan ERD Chen. |
| 3 | `LRS_BUBEE_LENGKAP.html` / `.png` / `.pdf` | **LRS Lengkap Aktual (23 Tabel Domain, 33 FK + 1 Relasi Logis OTP)** — Mencakup seluruh tabel domain MySQL `bubee_db` dibagi dalam 4 zona modul. |
| 4 | `DOKUMENTASI_ERD_LRS.pdf` | **Dokumen Gabungan Siap Cetak** — Berisi ringkasan arsitektur, gambar ERD Chen, LRS Ringkas, LRS Lengkap, tabel transformasi ERD ke LRS, dan kamus tabel. |
| 5 | `ERD_BUBEE.drawio` & `LRS_BUBEE.drawio` | **File Sumber Draw.io** — Dapat dibuka dan disunting bebas melalui [https://app.diagrams.net](https://app.diagrams.net) (13 entitas/tabel inti aktual). |

*(File mirror `ERD_BUBEE_LENGKAP.*`, `ERD_BUBEE_RINGKAS.*`, `ERD_BUBEE.*`, dan `public/docs/ERD_BUBEE_NOTASI_CHEN.*` juga telah disinkronkan agar tidak ada versi lama yang membingungkan.)*

---

## 2. Perbedaan ERD dan LRS (Agar Tidak Keliru Saat Ditanya)

1. **ERD (Entity Relationship Diagram — Notasi Chen):**
   - Menggambarkan **model konseptual bisnis** memakai **Persegi Panjang (Entitas)**, **Belah Ketupat (Relasi / kata kerja aktif)**, dan **Elips (Atribut)** dengan garis bawah pada Kunci Utama (PK).
   - **Tidak mencantumkan Foreign Key (FK)**, dan relasi Banyak-ke-Banyak (`M : N`) masih berbentuk belah ketupat dengan atribut relasi (misalnya `DIPERIKSA_FISIK` antara `PENERIMAAN_BARANG` dan `VARIAN_PRODUK`).
2. **LRS (Logical Record Structure):**
   - Merupakan **hasil transformasi ERD menjadi tabel fisik basis data** (`snake_case` sesuai MySQL `bubee_db`).
   - Menampilkan **Primary Key (`PK`, cetak tebal)**, **Foreign Key (`FK`, cetak miring)** beserta garis panah kardinalitas **`1` → `N`** (garis penuh untuk relasi utama, garis putus-putus untuk relasi opsional/sekunder/logis).
   - Setiap relasi **`M : N`** pada ERD dipecah menjadi **tabel penghubung (associative table)** di LRS:
     - `PENERIMAAN_BARANG` ↔ `VARIAN_PRODUK` (`M : N`) → menjadi tabel **`penerimaan_items`**
     - `STOK_OPNAME` ↔ `VARIAN_PRODUK` (`M : N`) → menjadi tabel **`opname_items`**
     - `PESANAN` ↔ `VARIAN_PRODUK` → menjadi tabel **`order_items`**
     - `RETUR` ↔ `DETAIL_PESANAN` → menjadi tabel **`retur_items`**

---

## 3. Pembagian 23 Tabel Domain Aktif dalam 4 Zona Modul

### Zona 1 — Pengguna, Keamanan Autentikasi, Notifikasi, Promo & Konfigurasi (7 Tabel)
- **`users`**: Data akun dengan **4 peran** (`admin`, `gudang`, `reseller`, `enduser`), status mitra reseller (`none`, `pending`, `approved`, `rejected`), NIK & foto KTP, serta dukungan login Google OAuth (`google_id`).
- **`app_notifications`**: Notifikasi real-time dalam aplikasi (lonceng + suara) untuk alur Admin ↔ Staff Gudang (`tugas_qc`, `qc_menunggu_acc`, `qc_disetujui`, `qc_hitung_ulang`, `stok_keluar_gudang`, `opname_selisih`).
- **`activity_logs`**: Jejak audit keamanan & operasional (termasuk `terima_catat`, `terima_edit`, `terima_qc_lapor`, `terima_acc`, `terima_hitung_ulang`).
- **`otps`**: Kode OTP 6-digit ber-hash dengan batas percobaan maksimal 5 kali (terhubung secara logis ke `users.email`).
- **`vouchers`**: Kode promo diskon persen atau nominal dengan batas kuota, minimal belanja, dan tanggal berlaku.
- **`settings`** & **`faqs`**: Tabel mandiri (tanpa FK) untuk pengaturan aplikasi dan konten pusat bantuan.

### Zona 2 — Transaksi Penjualan, Pembayaran & Purna Jual (6 Tabel)
- **`orders`**: Header transaksi (`kode` unik, `user_id`, `voucher_id` opsional, `total_produk`, `diskon`, `ongkir`, `berat_tagih_gram`, `total_bayar`, `kurir`, `resi`, `status`, `alasan_batal`, `bukti_bayar`, `snap_token`, fitur dropship).
- **`order_items`**: Detail item terjual yang mengunci `harga_satuan`, `subtotal`, dan `tipe_harga` (`enduser` | `reseller`) sebagai riwayat harga historis.
- **`notification_logs`**: Log pengiriman notifikasi WhatsApp Fonnte terkait transaksi.
- **`returs`** & **`retur_items`**: Pengajuan retur/komplain oleh pembeli atas pesanan berstatus `selesai` beserta rincian item yang dikembalikan.
- **`reviews`**: Ulasan bintang (1–5) dan foto dari pembeli; unik per kombinasi `(order_id, product_id, user_id)` sehingga 1 pesanan dengan banyak produk dapat menerima banyak ulasan (`1 : N`).

### Zona 3 — Katalog Produk, Multi-Varian 2-Kantong Stok & Keranjang (5 Tabel)
- **`products`** & **`product_variants`**: Menggunakan arsitektur **2 Kantong Stok terpisah**:
  - **`stok_gudang`**: Stok fisik di gudang yang sudah lolos QC dan **di-ACC Admin**, namun belum tayang untuk pembeli.
  - **`stok`**: Stok katalog yang aktif dijual kepada pembeli & reseller.
- **`product_prices`**: Skema harga grosir bertingkat (*tier pricing*) berdasarkan `level` dan `min_qty`.
- **`product_images`**: Galeri multi-foto produk berurut.
- **`carts`**: Keranjang belanja sementara per `(user_id, product_id, variant_id)`.

### Zona 4 — Pengelolaan Gudang (WMS), Alur QC 4-Tahap ACC & Opname (5 Tabel)
- **`penerimaan`**: Header surat jalan kedatangan barang yang memiliki **4 Foreign Key peran ke `users`** untuk pemisahan tugas ketat (*separation of duties*):
  1. `user_id` — Admin pencatat surat jalan.
  2. `assigned_to` — PIC Staff Gudang yang ditugaskan (petugas lain diblokir `403`).
  3. `verified_by` — Staff Gudang yang melakukan cek fisik QC.
  4. `approved_by` — Admin yang menyetujui (ACC) atau meminta hitung ulang.
  - Dilengkapi `blind_count` (mode hitung buta anti-curang), `catatan_admin`, `catatan_acc`, `foto_surat_jalan`, dan **6 status alur 4 tahap**: `dicatat` → `menunggu_acc` ↔ `hitung_ulang` → `diverifikasi` / `bermasalah` / `ditolak`.
- **`penerimaan_items`**: Rincian barang datang per varian (wajib pilih varian untuk produk bervarian) dengan 5 kategori hasil pengecekan fisik (`qty_lolos`, `qty_rusak`, `qty_kurang`, `qty_salah`, `qty_lebih`) serta `foto_bukti` (wajib bila ada rusak/salah).
- **`opname_sesi`** & **`opname_items`**: Stock opname terpandu yang memisahkan cakupan `sumber_stok` (`gudang` vs `katalog`), membandingkan `snapshot` sistem vs `fisik` nyata + foto bukti selisih besar.
- **`stock_mutations`**: Buku besar mutasi stok untuk kedua kantong (`sumber_stok`: `gudang` | `katalog`) dengan `stok_sebelum`, `stok_sesudah`, `keterangan`, dan `foto_bukti` (wajib untuk stok keluar manual rusak/sample/lainnya).

---

## 4. Narasi Alur Bisnis Utama (Siap Dibacakan Saat Presentasi)

1. **Alur Kedatangan & Pengendalian Gudang (4 Tahap Anti-Curang):**
   - **Tahap 1 (Catat):** Admin mencatat surat jalan di `penerimaan` + `penerimaan_items` (wajib pilih varian, mode `blind_count` aktif). Surat jalan masih dapat diedit Admin selama berstatus `dicatat`. Sistem mengirim notifikasi real-time ke `app_notifications` milik Staff Gudang tanpa membocorkan angka klaim. Stok belum bertambah.
   - **Tahap 2 (Cek Fisik Gudang):** Staff Gudang menghitung fisik barang secara nyata (Bagus, Rusak, Salah) dan wajib mengunggah `foto_bukti` jika ada barang rusak/salah. Server menghitung otomatis selisih Kurang/Lebih dan mengunci batas lolos maksimal sebesar klaim (anti-inflasi). Status menjadi `menunggu_acc` (stok tetap tertahan) dan Admin mendapat notifikasi real-time.
   - **Tahap 3 (Keputusan Admin — ACC atau Hitung Ulang):** Admin memeriksa laporan QC. Jika diragukan, Admin menekan **Minta Hitung Ulang** (`hitung_ulang`) dengan alasan wajib dan tugas kembali ke antrean teratas gudang. Jika sesuai, Admin menekan **ACC**, sehingga `qty_lolos` resmi masuk ke `stok_gudang` secara atomik (tercatat di `stock_mutations` dengan `sumber_stok = 'gudang'`).
   - **Tahap 4 (Rilis ke Katalog):** Admin memilih jumlah yang ingin dirilis dari `stok_gudang` ke `stok` katalog pembeli dan mengaktifkan produk draf agar tampil di toko.
2. **Alur Belanja, Checkout & Purna Jual:**
   - Pembeli/Reseller memilih varian ke `carts`, lalu checkout ke `orders` + `order_items` (opsional `vouchers`). Pengurangan `stok` katalog memakai transaksi atomik (`lockForUpdate`) dan tercatat di `stock_mutations` (`sumber_stok = 'katalog'`).
   - Setelah pesanan berstatus `selesai`, pembeli dapat mengajukan `returs` + `retur_items` atau menulis `reviews` terverifikasi.

---

## 5. Daftar Tanya-Jawab Penting Saat Sidang

- **Tanya: Mengapa tabel `penerimaan` memiliki 4 Foreign Key (`user_id`, `assigned_to`, `verified_by`, `approved_by`) ke tabel `users` yang sama?**  
  **Jawab:** Untuk menerapkan kontrol internal *separation of duties* (pemisahan wewenang) dan jejak audit yang jelas. Satu surat jalan melibatkan peran berbeda di tiap tahap: Admin pencatat, PIC Gudang yang ditugaskan, petugas yang menghitung fisik, dan Admin yang meng-ACC. Semua mengacu ke `users.id` agar tidak terjadi duplikasi tabel akun.
- **Tanya: Mengapa stok dipisah menjadi dua kolom (`stok_gudang` dan `stok`) pada `product_variants` dan `products`?**  
  **Jawab:** Agar barang baru yang baru lolos QC gudang tidak langsung terbaca sebagai stok jual oleh pembeli sebelum Admin selesai mengecek harga, foto, dan menyetujui perilisan ke katalog. Setiap perpindahan antar-kantong tercatat di `stock_mutations` melalui kolom `sumber_stok`.
- **Tanya: Mengapa jumlah tabel di ERD Chen (13 entitas) berbeda dengan LRS Lengkap (23 tabel)?**  
  **Jawab:** ERD Notasi Chen memodelkan entitas konseptual inti proses bisnis agar mudah dibaca (dan relasi `M:N` belum dipecah). Saat ditransformasikan menjadi LRS Lengkap, relasi `M:N` dipecah menjadi tabel penghubung (`penerimaan_items`, `opname_items`, `retur_items`), dilengkapi tabel detail katalog (`product_prices`, `product_images`), tabel keamanan/log (`otps`, `activity_logs`, `notification_logs`), dan tabel utilitas mandiri (`settings`, `faqs`). Total 23 tabel tersebut 100% cocok dengan 23 Model Eloquent aktif di Laravel.
- **Tanya: Mengapa relasi `orders` ke `reviews` adalah `1 : N` bukan `1 : 1`?**  
  **Jawab:** Karena satu pesanan (`orders`) dapat memuat beberapa produk berbeda pada `order_items`, dan pembeli berhak memberi satu ulasan untuk masing-masing produk pada pesanan yang sudah selesai (dijaga oleh *composite unique key* `(order_id, product_id, user_id)`).
