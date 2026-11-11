# PANDUAN PENJELASAN ERD & LRS RINGKAS (UNTUK SIDANG / PRESENTASI)
**Platform E-Commerce Tumbler Bubee**

Dokumen ini disusun untuk memudahkan Anda menjelaskan **Entity Relationship Diagram (ERD)** dan **Logical Record Structure (LRS)** di hadapan dosen penguji atau audiens tanpa kebingungan.

---

## 1. Kenapa Versi Ini Jauh Lebih Ringkas?
Sebelumnya terdapat lebih dari 22–30 tabel di database sistem yang mencakup tabel teknis framework (seperti `sessions`, `jobs`, `cache`, `activity_logs`, `otps`, sesi `opname`, dll.). 

Untuk presentasi akademik maupun bisnis, **fokus utama adalah proses bisnis inti (Core Transaction & Catalog Flow)**. Oleh karena itu, kita mereduksinya menjadi **7 Entitas Utama** yang saling terhubung erat:

| Entitas | Peran / Deskripsi |
| :--- | :--- |
| **`USERS`** | Menyimpan data akun pengguna, baik pembeli reguler, reseller, maupun admin. |
| **`PRODUCTS`** | Master data katalog tumbler (nama, kategori, harga dasar, berat, foto). |
| **`PRODUCT_VARIANTS`** | Pilihan varian tumbler (warna, ukuran, SKU, stok spesifik per varian). |
| **`CARTS`** | Keranjang belanja sementara sebelum checkout. |
| **`ORDERS`** | Transaksi pesanan yang memuat total pembayaran, status, kurir, dan no. resi. |
| **`ORDER_ITEMS`** | Rincian barang apa saja dan berapa qty yang dibeli pada satu nomor pesanan. |
| **`REVIEWS`** | Ulasan bintang (1–5) dan testimoni dari pembeli setelah pesanan selesai. |

---

## 2. Cara Menjelaskan ERD (Entity Relationship Diagram)

Buka file **`ERD_RINGKAS_PRESENTASI.pdf`** atau **`ERD_RINGKAS.png`**, lalu ikuti alur narasi 4 langkah berikut:

> ### Narasi Presentasi:
> *"Bapak/Ibu Penguji, perancangan basis data pada sistem E-Commerce Bubee terbagi menjadi 3 pilar utama: Manajemen Pengguna, Katalog Produk Multi-Varian, dan Transaksi Penjualan."*

### Langkah 1: Hubungan Katalog Produk (Products ➔ Variants)
* **`PRODUCTS` (1) ke `PRODUCT_VARIANTS` (N)**: 
  * *Penjelasan*: Satu jenis tumbler (`PRODUCTS`) dapat memiliki banyak varian warna atau ukuran (`PRODUCT_VARIANTS`). Setiap varian memiliki stok dan SKU-nya masing-masing.

### Langkah 2: Alur Pemilihan Barang (Users + Variants ➔ Carts)
* **`USERS` (1) ke `CARTS` (N)** & **`PRODUCT_VARIANTS` (1) ke `CARTS` (N)**:
  * *Penjelasan*: Saat user menyukai sebuah varian tumbler, data disimpan ke keranjang belanja (`CARTS`) sebagai jembatan relasi banyak-ke-banyak (Many-to-Many) antara User dan Varian Barang sebelum proses checkout dilakukan.

### Langkah 3: Eksekusi Transaksi (Orders ➔ Order Items)
* **`USERS` (1) ke `ORDERS` (N)**:
  * *Penjelasan*: Satu user dapat melakukan banyak transaksi pesanan dari waktu ke waktu.
* **`ORDERS` (1) ke `ORDER_ITEMS` (N)** & **`PRODUCT_VARIANTS` (1) ke `ORDER_ITEMS` (N)**:
  * *Penjelasan*: Pada saat checkout berhasil, sistem membuat satu *Header Transaksi* di tabel `ORDERS` (menyimpan no resi, status pembayaran, dan total tagihan) dan mencatat setiap barang yang dibeli ke tabel rincian `ORDER_ITEMS`. Hal ini menjaga riwayat harga saat transaksi terjadi meskipun harga produk berubah di masa depan.

### Langkah 4: Umpan Balik / Feedback (Reviews)
* **`ORDERS` (1) ke `REVIEWS` (1)**:
  * *Penjelasan*: Setelah status pesanan berubah menjadi 'Selesai', pembeli dapat memberikan rating kepuasan dan testimoni di tabel `REVIEWS`.

---

## 3. Cara Menjelaskan LRS (Logical Record Structure)

Buka file **`LRS_RINGKAS_PRESENTASI.pdf`** atau **`LRS_RINGKAS.png`**:

> ### Narasi Presentasi:
> *"Pada diagram LRS, kami menggambarkan struktur fisik tabel hasil transformasi dari ERD lengkap dengan tipe data, Primary Key (`*`), dan Foreign Key (`**`) sebagai pointer integritas referensial antar tabel."*

1. **Integritas Relasi**:
   - Kolom `user_id` di tabel `ORDERS` merujuk langsung ke `id` (PK) di tabel `USERS`.
   - Kolom `order_id` di tabel `ORDER_ITEMS` merujuk ke `id` (PK) di tabel `ORDERS`.
   - Kolom `variant_id` di `ORDER_ITEMS` merujuk ke `id` (PK) di tabel `PRODUCT_VARIANTS` untuk pengurangan stok otomatis.
2. **Kelebihan Struktur Ini**:
   - **Ternormalisasi (3NF)**: Menghindari redundansi data (data produk tidak diduplikasi di tabel transaksi).
   - **Data Aman & Konsisten**: Relasi `CASCADE` / `RESTRICT` mencegah pesanan terhapus tanpa jejak audit.

---

## 4. Lokasi File Dokumen Baru Anda
Semua file versi ringkas sudah dibuat di folder:
`C:\xampp\htdocs\project bubee\project bubee\DOKUMENTASI_ERD_LRS\RINGKAS_PRESENTASI\`

- 📄 **`ERD_RINGKAS_PRESENTASI.pdf`** (Siap cetak / dimasukkan ke slide presentasi)
- 🖼️ **`ERD_RINGKAS.png`** (Gambar resolusi tinggi ERD)
- 📄 **`LRS_RINGKAS_PRESENTASI.pdf`** (Dokumen LRS format standar akademik)
- 🖼️ **`LRS_RINGKAS.png`** (Gambar resolusi tinggi LRS)
- 🌐 **`ERD_RINGKAS.html` & `LRS_RINGKAS.html`** (Bisa dibuka langsung di browser)

