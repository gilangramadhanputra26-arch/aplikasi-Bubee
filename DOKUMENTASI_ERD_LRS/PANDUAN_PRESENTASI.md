# PANDUAN PENJELASAN ERD & LRS BUBEE
**Dokumentasi Resmi Basis Data E-Commerce Bubee**

Dokumen ini disusun untuk membantu Anda menjelaskan diagram ERD dan LRS baru dengan lancar dan percaya diri saat ujian sidang, presentasi skripsi/tugas akhir, atau review proyek.

---

## 1. File Diagram yang Tersedia

Seluruh file tersimpan rapi di dalam folder:
📂 `C:\xampp\htdocs\project bubee\project bubee\DOKUMENTASI_ERD_LRS\`

1. **`ERD_BUBEE.drawio`**  
   👉 File asli **Draw.io**. Cara membukanya:
   - Kunjungi website: **[https://app.diagrams.net](https://app.diagrams.net)** (Draw.io)
   - Pilih menu **File ➔ Open From ➔ Device**, lalu pilih file `ERD_BUBEE.drawio`.
   - Anda bisa bebas mengubah warna, memperbesar font, atau menggeser posisi tabel sesuai selera.
2. **`LRS_BUBEE.drawio`**  
   👉 File asli Draw.io untuk struktur fisik LRS (Logical Record Structure) dengan foreign key pointer referensial.
3. **`ERD_BUBEE.pdf`**  
   👉 File PDF landscape kualitas vektor siap cetak untuk dilampirkan ke dokumen laporan.
4. **`ERD_BUBEE.png`**  
   👉 Gambar resolusi tinggi siap di-copy-paste ke slide presentasi PowerPoint atau Canva.

---

## 2. Struktur 7 Entitas Inti Sistem

| No | Entitas | Peran dalam Sistem |
| :---: | :--- | :--- |
| 1 | **`users`** | Menyimpan seluruh data akun pengguna, yang terbagi dalam peran (`admin`, `reseller`, dan `enduser`/pembeli biasa). |
| 2 | **`products`** | Master katalog produk tumbler (nama barang, kategori, berat, foto sampul, dan status aktif). |
| 3 | **`product_variants`** | Detail varian dari produk tersebut (warna, ukuran/kapasitas mL, stok per varian, harga retail, dan harga reseller). |
| 4 | **`carts`** | Keranjang belanja sementara sebelum pembeli melanjutkan ke tahap checkout. |
| 5 | **`orders`** | Header transaksi penjualan (menyimpan kode transaksi unik, user pembeli, total pembayaran, status, kurir, dan no. resi pengiriman). |
| 6 | **`order_items`** | Detail rincian barang apa saja, varian ukuran/warna apa, dan berapa kuantitas yang dibeli pada nomor order tersebut. |
| 7 | **`reviews`** | Ulasan bintang (1–5) dan testimoni kepuasan pembeli setelah pesanan berstatus selesai. |

---

## 3. Skrip Narasi Cara Menjelaskan ke Penguji (Hafalkan 4 Langkah Ini)

> *"Selamat pagi/siang Bapak/Ibu Dosen Penguji. Pada aplikasi E-Commerce Bubee ini, basis data dirancang dengan memfokuskan pada arsitektur transaksi dan katalog multi-varian yang telah memenuhi kaidah normalisasi 3NF. Terdapat 7 entitas utama yang saling berelasi:"*

### Langkah 1: Pengguna & Katalog Varian (1 : N)
* *"Pertama, satu master produk tumbler (`products`) dapat memiliki banyak pilihan varian (`product_variants`) melalui relasi **One-to-Many (1:N)**. Misalnya produk Tumbler Tyeso memiliki varian kapasitas 750mL dan 1000mL dengan pilihan warna yang berbeda. Setiap varian memiliki stok dan harga tersendiri."*

### Langkah 2: Keranjang Belanja Sementara (Carts)
* *"Kedua, ketika pembeli memilih barang, data ditampung sementara di entitas `carts` yang menghubungkan `user_id` dengan `variant_id` sebelum pesanan dibayar."*

### Langkah 3: Pemisahan Header & Detail Pesanan (Orders ➔ Order Items)
* *"Ketiga, saat proses checkout berhasil, sistem membuat satu baris data transaksi utama di entitas `orders` (menyimpan no pesanan, total bayar, status, dan resi). Lalu rincian setiap item barang yang dibeli dicatat ke `order_items` dengan relasi **One-to-Many (1:N)**. Pemisahan header dan detail ini bertujuan menjaga integritas data harga beli historis agar tidak berubah meskipun harga master produk sewaktu-waktu diubah oleh admin."*

### Langkah 4: Ulasan Produk Pasca Pembelian (Reviews)
* *"Keempat, setelah pesanan diterima dan statusnya 'Selesai', pembeli dapat memberikan rating dan ulasan di entitas `reviews` yang terhubung secara valid ke pesanan yang bersangkutan."*

---

> [!TIP]
> **Jika Penguji Bertanya:**  
> *"Kenapa tabelnya hanya 7, bukankah di database ada tabel lain seperti tabel session, logs, atau migrasi?"*  
> **Jawaban:**  
> *"Tabel-tabel tersebut adalah tabel utilitas bawaan framework Laravel (seperti manajemen cache, session, dan audit log sistem) yang sengaja dipisahkan dari diagram proses bisnis utama ini agar fokus memodelkan alur transaksi e-commerce dan katalog produk."*
