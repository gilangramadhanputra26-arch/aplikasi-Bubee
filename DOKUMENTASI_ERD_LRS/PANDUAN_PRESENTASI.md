# PANDUAN PENJELASAN ERD & LRS — APLIKASI BUBEE
**Dokumentasi Resmi Perancangan Basis Data (Normalisasi Bentuk Normal Ketiga / 3NF)**

Dokumen ini disusun sebagai acuan resmi presentasi, ujian sidang, maupun tinjauan teknis atas rancangan basis data **Aplikasi Bubee** dengan fitur **Portal Petugas Gudang**, **Sistem 2 Kantong Stok (`stok_gudang` dan `stok_katalog`)**, **Notifikasi Waktu Nyata Dalam Aplikasi**, serta **Alur 4 Tahap Kedatangan Barang (Mode Hitung Buta, Persetujuan Admin & Minta Hitung Ulang)**.

---

## 1. Daftar File Dokumentasi Terbaru

Seluruh file terbaru tersimpan di folder `DOKUMENTASI_ERD_LRS\`:

| No | Nama File | Fungsi & Peruntukan |
| :---: | :--- | :--- |
| 1 | `ERD_BUBEE_NOTASI_CHEN_RAPI.html` / `.png` / `.pdf` | **ERD Konseptual (Notasi Chen Klasik)** — 13 Entitas Utama, 15 Relasi kata kerja Bahasa Indonesia, tanpa Kunci Asing, nol garis bersilangan. |
| 2 | `LRS_BUBEE_RINGKAS.html` / `.png` / `.pdf` | **LRS Ringkas Presentasi Landscape (15 Tabel Inti, 27 Kunci Asing)** — Gaya polos 2 warna akademik; selaras 1-ke-1 dengan seluruh entitas ERD Chen (termasuk `sesi_opname` & `detail_opname`). |
| 3 | `LRS_BUBEE_LENGKAP.html` / `.png` / `.pdf` | **LRS Lengkap (23 Tabel, 33 Kunci Asing + 1 Relasi Logis Kode OTP)** — Mencakup seluruh 23 tabel basis data dalam 4 kelompok modul. |
| 4 | `DOKUMENTASI_ERD_LRS.pdf` | **Dokumen Gabungan Siap Cetak (5 Halaman)** — Berisi ringkasan arsitektur, gambar ERD Chen, LRS Ringkas, LRS Lengkap, tabel transformasi ERD ke LRS, dan kamus 23 tabel. |
| 5 | `ERD_BUBEE.drawio` & `LRS_BUBEE.drawio` | **File Sumber Draw.io (100% Bahasa Indonesia)** — Dapat dibuka dan disunting bebas melalui [https://app.diagrams.net](https://app.diagrams.net). |

---

## 2. Perbedaan ERD dan LRS (Agar Tidak Keliru Saat Ditanya)

1. **ERD (Diagram Hubungan Entitas — Notasi Chen):**
   - Menggambarkan **model konseptual bisnis** memakai **Persegi Panjang (Entitas)**, **Belah Ketupat (Relasi kata kerja aktif)**, dan **Elips (Atribut)** dengan garis bawah pada Kunci Utama.
   - **Tidak mencantumkan Kunci Asing (FK)**, dan relasi Banyak-ke-Banyak (`M : N`) masih berbentuk belah ketupat dengan atribut relasi (misalnya `DIPERIKSA FISIK` antara `PENERIMAAN_BARANG` dan `VARIAN_PRODUK`).
2. **LRS (Struktur Rekaman Logis):**
   - Merupakan **hasil transformasi ERD menjadi tabel fisik basis data** menggunakan penamaan konsisten Bahasa Indonesia.
   - Menampilkan **Kunci Utama (`PK`, cetak tebal)**, **Kunci Asing (`FK`, cetak miring)** beserta garis panah kardinalitas **`1` → `N`** (garis penuh untuk relasi utama, garis putus-putus untuk relasi opsional/sekunder/logis).
   - Setiap relasi **`M : N`** pada ERD dipecah menjadi **tabel penghubung** di LRS:
     - `PENERIMAAN_BARANG` ↔ `VARIAN_PRODUK` (`M : N`) → menjadi tabel **`detail_penerimaan`**
     - `STOK_OPNAME` ↔ `VARIAN_PRODUK` (`M : N`) → menjadi tabel **`detail_opname`**
     - `PESANAN` ↔ `VARIAN_PRODUK` → menjadi tabel **`detail_pesanan`**
     - `RETUR` ↔ `DETAIL_PESANAN` → menjadi tabel **`detail_retur`**

---

## 3. Pembagian 23 Tabel Basis Data dalam 4 Kelompok Modul

### Kelompok 1 — Pengguna, Keamanan, Notifikasi, Promo & Konfigurasi (7 Tabel)
- **`pengguna`**: Data akun dengan **4 peran** (`admin`, `petugas_gudang`, `mitra_grosir`, `pembeli`), status mitra (`menunggu`, `disetujui`, `ditolak`), NIK & foto KTP, serta dukungan masuk akun Google (`id_google`).
- **`notifikasi`**: Notifikasi waktu nyata dalam aplikasi (lonceng + suara) untuk alur Admin ↔ Petugas Gudang (tugas cek, menunggu persetujuan, disetujui, hitung ulang, stok keluar gudang, selisih opname).
- **`log_aktivitas`**: Jejak audit keamanan & operasional seluruh aksi penting.
- **`kode_otp`**: Kode verifikasi 6 angka tersandi dengan batas percobaan maksimal 5 kali (terhubung secara logis ke `pengguna.surel`).
- **`voucher`**: Kode promo diskon persen atau nominal dengan batas kuota, minimal belanja, dan tanggal berlaku.
- **`pengaturan`** & **`bantuan_faq`**: Tabel mandiri (tanpa Kunci Asing) untuk pengaturan toko dan pusat bantuan pelanggan.

### Kelompok 2 — Transaksi Penjualan, Pembayaran & Purna Jual (6 Tabel)
- **`pesanan`**: Induk transaksi (`kode_pesanan` unik, `id_pengguna`, `id_voucher` opsional, `total_produk`, `diskon`, `ongkir`, `berat_tagih_gram`, `total_bayar`, `kurir`, `no_resi`, `status_pesanan`, `bukti_bayar`, `token_pembayaran`).
- **`detail_pesanan`**: Rincian barang terjual yang mengunci `harga_satuan`, `subtotal`, dan `jenis_harga` (`eceran` | `grosir`) sebagai riwayat harga historis.
- **`log_notifikasi_wa`**: Riwayat pengiriman pesan WhatsApp terkait transaksi.
- **`retur`** & **`detail_retur`**: Pengajuan retur/keluhan oleh pembeli atas pesanan berstatus `selesai` beserta rincian barang yang dikembalikan.
- **`ulasan`**: Ulasan bintang (1–5) dan foto dari pembeli; unik per kombinasi `(id_pesanan, id_produk, id_pengguna)` sehingga 1 pesanan multi-produk dapat menerima banyak ulasan (`1 : N`).

### Kelompok 3 — Katalog Produk, Multi-Varian 2 Kantong Stok & Keranjang (5 Tabel)
- **`produk`** & **`varian_produk`**: Menggunakan arsitektur **2 Kantong Stok terpisah**:
  - **`stok_gudang`**: Stok fisik di gudang yang sudah lolos pemeriksaan fisik dan **disetujui Admin**, namun belum tayang untuk pembeli.
  - **`stok_katalog`**: Stok katalog yang aktif dijual kepada pembeli & mitra grosir.
- **`harga_bertingkat`**: Skema harga grosir bertingkat berdasarkan tingkat pembeli dan jumlah minimal.
- **`foto_produk`**: Galeri multi-foto produk berurut.
- **`keranjang`**: Keranjang belanja sementara per `(id_pengguna, id_produk, id_varian)`.

### Kelompok 4 — Pengelolaan Gudang, Alur Cek Fisik 4 Tahap & Opname (5 Tabel)
- **`penerimaan_barang`**: Induk surat jalan kedatangan barang yang memiliki **4 Kunci Asing peran ke `pengguna`** untuk pemisahan tugas ketat:
  1. `id_admin_catat` — Admin pencatat surat jalan.
  2. `id_pic_gudang` — Petugas Gudang yang ditugaskan.
  3. `id_petugas_cek` — Petugas Gudang yang menghitung fisik barang.
  4. `id_admin_setuju` — Admin yang menyetujui atau meminta hitung ulang.
  - Dilengkapi `mode_hitung_buta` (anti-curang), `catatan_setuju`, dan **6 status alur 4 tahap**: `dicatat` → `menunggu_setuju` ↔ `hitung_ulang` → `disetujui` / `bermasalah` / `ditolak`.
- **`detail_penerimaan`**: Rincian barang datang per varian dengan 5 kategori hasil pengecekan fisik (`jml_lolos`, `jml_rusak`, `jml_kurang`, `jml_salah`, `jml_lebih`) serta `foto_bukti` (wajib bila ada rusak/salah).
- **`sesi_opname`** & **`detail_opname`**: Penghitungan ulang stok terpandu yang memisahkan cakupan `sumber_stok` (`gudang` vs `katalog`), membandingkan `stok_sistem` vs `stok_fisik` nyata + foto bukti selisih.
- **`mutasi_stok`**: Buku besar mutasi stok untuk kedua kantong (`sumber_stok`: `gudang` | `katalog`) dengan `stok_awal`, `stok_akhir`, `keterangan`, dan `foto_bukti`.

---

## 4. Narasi Alur Bisnis Utama (Siap Dibacakan Saat Presentasi)

1. **Alur Kedatangan & Pengendalian Gudang (4 Tahap Anti-Curang):**
   - **Tahap 1 (Catat):** Admin mencatat surat jalan di `penerimaan_barang` + `detail_penerimaan` (wajib pilih varian, `mode_hitung_buta` aktif). Surat jalan masih dapat diubah Admin selama berstatus `dicatat`. Sistem mengirim notifikasi waktu nyata ke Petugas Gudang tanpa menampilkan angka klaim. Stok belum bertambah.
   - **Tahap 2 (Cek Fisik Gudang):** Petugas Gudang menghitung fisik barang secara nyata (Bagus, Rusak, Salah) dan wajib mengunggah `foto_bukti` jika ada barang rusak/salah. Sistem menghitung otomatis selisih Kurang/Lebih dan membatasi jumlah lolos maksimal sebesar klaim. Status menjadi `menunggu_setuju` (stok tetap tertahan) dan Admin mendapat notifikasi waktu nyata.
   - **Tahap 3 (Keputusan Admin — Setujui atau Hitung Ulang):** Admin meninjau laporan pemeriksaan. Jika diragukan, Admin menekan **Minta Hitung Ulang** (`hitung_ulang`) dengan alasan wajib dan tugas kembali ke antrean teratas gudang. Jika sesuai, Admin menekan **Setujui**, sehingga `jml_lolos` resmi masuk ke `stok_gudang` secara terkunci (tercatat di `mutasi_stok` dengan `sumber_stok = 'gudang'`).
   - **Tahap 4 (Rilis ke Katalog):** Admin memilih jumlah yang ingin dirilis dari `stok_gudang` ke `stok_katalog` pembeli dan mengaktifkan produk draf agar tampil di toko.
2. **Alur Belanja, Pembayaran & Purna Jual:**
   - Pembeli/Mitra Grosir memilih varian ke `keranjang`, lalu membuat `pesanan` + `detail_pesanan` (opsional `voucher`). Pengurangan `stok_katalog` memakai penguncian transaksi dan tercatat di `mutasi_stok` (`sumber_stok = 'katalog'`).
   - Setelah pesanan berstatus `selesai`, pembeli dapat mengajukan `retur` + `detail_retur` atau menulis `ulasan` terverifikasi.

---

## 5. Daftar Tanya-Jawab Penting Saat Sidang

- **Tanya: Mengapa tabel `penerimaan_barang` memiliki 4 Kunci Asing (`id_admin_catat`, `id_pic_gudang`, `id_petugas_cek`, `id_admin_setuju`) ke tabel `pengguna` yang sama?**  
  **Jawab:** Untuk menerapkan pemisahan wewenang dan jejak audit yang jelas. Satu surat jalan melibatkan peran berbeda di tiap tahap: Admin pencatat, Petugas Gudang yang ditugaskan, petugas pemeriksa fisik, dan Admin penyetuju. Semua merujuk ke `pengguna.id_pengguna` agar tidak terjadi duplikasi tabel akun.
- **Tanya: Mengapa stok dipisah menjadi dua kolom (`stok_gudang` dan `stok_katalog`) pada `varian_produk` dan `produk`?**  
  **Jawab:** Agar barang baru yang lolos pemeriksaan gudang tidak langsung terbaca sebagai stok jual oleh pembeli sebelum Admin selesai mengatur harga, foto, dan merilisnya ke katalog. Setiap perpindahan antar-kantong tercatat di `mutasi_stok` melalui kolom `sumber_stok`.
- **Tanya: Mengapa jumlah entitas di ERD Chen (13 entitas) berbeda dengan LRS Lengkap (23 tabel)?**  
  **Jawab:** ERD Notasi Chen memodelkan entitas konseptual inti proses bisnis agar mudah dibaca (dan relasi `M:N` belum dipecah). Saat ditransformasikan menjadi LRS Lengkap, relasi `M:N` dipecah menjadi tabel penghubung (`detail_penerimaan`, `detail_opname`, `detail_retur`), dilengkapi tabel rincian katalog (`harga_bertingkat`, `foto_produk`), tabel keamanan/log (`kode_otp`, `log_aktivitas`, `log_notifikasi_wa`), dan tabel mandiri (`pengaturan`, `bantuan_faq`).
- **Tanya: Mengapa relasi `pesanan` ke `ulasan` adalah `1 : N` bukan `1 : 1`?**  
  **Jawab:** Karena satu pesanan dapat memuat beberapa produk berbeda pada `detail_pesanan`, dan pembeli berhak memberi satu ulasan untuk masing-masing produk pada pesanan yang sudah selesai (dijaga aturan unik kombinasi `id_pesanan`, `id_produk`, `id_pengguna`).
