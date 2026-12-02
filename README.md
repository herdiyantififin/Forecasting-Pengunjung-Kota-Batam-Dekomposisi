# Forecasting Pengunjung Kota Batam Menggunakan Metode Dekomposisi

## Deskripsi Proyek

Proyek ini merupakan aplikasi web untuk melakukan perhitungan peramalan jumlah pengunjung Kota Batam menggunakan metode Dekomposisi. Proyek ini dikembangkan sebagai tugas mata kuliah Forecasting pada Program Studi Sistem Informasi.

Aplikasi ini dibuat menggunakan PHP, HTML, CSS, dan Bootstrap, serta terintegrasi dengan database MySQL untuk menyimpan dan mengelola data pengunjung.

## Fitur Aplikasi

- **Manajemen Data (CRUD):** Menambahkan, melihat, mengubah, dan menghapus data pengunjung.
- **Perhitungan Forecasting:** Mengolah data pengunjung menggunakan metode Dekomposisi.
- **Perhitungan Komponen:** Menampilkan perhitungan Moving Average (MA), Centered Moving Average (CMA), tren, dan komponen dekomposisi lainnya.
- **Hasil Peramalan:** Menampilkan hasil forecasting berdasarkan data yang tersimpan di database.
- **Evaluasi Kesalahan:** Menghitung nilai Mean Squared Error (MSE) dan Mean Absolute Percentage Error (MAPE).

## Metode dan Perhitungan

Metode Dekomposisi digunakan untuk menguraikan data deret waktu menjadi beberapa komponen, sehingga pola data dapat dianalisis untuk menghasilkan peramalan.

Beberapa komponen dan perhitungan yang ditampilkan dalam aplikasi meliputi:

- Moving Average (MA)
- Centered Moving Average (CMA)
- Perhitungan tren menggunakan variabel X, X², dan XY
- Centered Moving Average Trend (CMAT)
- Seasonal Index (SI)
- Hasil Forecasting
- Error, Absolute Error (ABSE), dan Absolute Error Squared (AF2)
- Evaluasi menggunakan MSE dan MAPE

## Teknologi yang Digunakan

- PHP
- HTML
- CSS
- Bootstrap 4
- MySQL
- XAMPP


*Catatan: Struktur di atas merupakan contoh. Sesuaikan nama file dan folder dengan struktur proyek sebenarnya.*

## Cara Menjalankan Aplikasi

1. Clone repository ini atau unduh source code.
2. Pindahkan folder proyek ke direktori `htdocs` pada XAMPP.
3. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
4. Buka phpMyAdmin melalui `http://localhost/phpmyadmin`.
5. Buat database sesuai nama yang digunakan pada konfigurasi `db.php`.
6. Import file database `.sql` jika tersedia.
7. Sesuaikan konfigurasi koneksi database pada file `db.php`.
8. Buka aplikasi melalui browser:

```text
http://localhost/forecasting/
```

## Tujuan Proyek

Proyek ini bertujuan menerapkan materi forecasting ke dalam sebuah aplikasi berbasis web, sekaligus mengintegrasikan proses perhitungan peramalan dengan pengelolaan data menggunakan database.
