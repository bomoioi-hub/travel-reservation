# Travel Reservation

Sistem reservasi berbasis web untuk tiket pesawat, kamar hotel, dan paket tur lokal. Customer memesan beberapa produk dalam satu booking dan membayar lewat transfer, operator mengelola produknya sendiri, dan Owner memeriksa pembayaran serta memutuskan pembatalan.

Aplikasi ini dibangun dengan Laravel 13, Bootstrap 5, dan MariaDB. Bootstrap dan hurufnya disimpan di dalam proyek, sehingga Node.js tidak diperlukan untuk menjalankannya.

![Beranda](docs/screenshots/beranda.png)

## Tampilan

Semua data pada gambar berikut adalah data contoh.

### Customer

| Pendaftaran | Mencari penerbangan |
| --- | --- |
| ![Pendaftaran](docs/screenshots/pendaftaran.png) | ![Mencari penerbangan](docs/screenshots/penerbangan.png) |
| **Memilih kamar hotel** | **Memilih tanggal tur** |
| ![Memilih kamar hotel](docs/screenshots/hotel.png) | ![Memilih tanggal tur](docs/screenshots/tur.png) |
| **Keranjang berisi beberapa produk** | **Pembayaran dan batas waktunya** |
| ![Keranjang berisi beberapa produk](docs/screenshots/keranjang.png) | ![Pembayaran dan batas waktunya](docs/screenshots/pembayaran.png) |
| **Daftar booking** | **Tampilan ponsel** |
| ![Daftar booking](docs/screenshots/daftar-booking.png) | <img src="docs/screenshots/ponsel.png" alt="Tampilan ponsel" width="260"> |

### Operator

Operator juga mengelola produknya lewat halaman yang sama dengan Owner, terbatas pada produk miliknya.

| Pesanan yang ditugaskan | Mengajukan pembatalan |
| --- | --- |
| ![Pesanan yang ditugaskan](docs/screenshots/pesanan-operator.png) | ![Mengajukan pembatalan](docs/screenshots/pembatalan-operator.png) |

### Owner

| Dasbor | Daftar booking |
| --- | --- |
| ![Dasbor](docs/screenshots/dasbor-owner.png) | ![Daftar booking](docs/screenshots/kelola-booking.png) |
| **Memeriksa bukti bayar** | **Memutuskan pembatalan** |
| ![Memeriksa bukti bayar](docs/screenshots/validasi-pembayaran.png) | ![Memutuskan pembatalan](docs/screenshots/keputusan-pembatalan.png) |
| **Mengelola produk** | **Mengelola pengguna** |
| ![Mengelola produk](docs/screenshots/kelola-produk.png) | ![Mengelola pengguna](docs/screenshots/pengguna.png) |
| **Laporan keuangan** | **Jejak audit** |
| ![Laporan keuangan](docs/screenshots/laporan-keuangan.png) | ![Jejak audit](docs/screenshots/jejak-audit.png) |
| **Pengaturan** |  |
| ![Pengaturan](docs/screenshots/pengaturan.png) |  |

## Peran pengguna

Setiap akun hanya memiliki satu peran. Pendaftaran mandiri selalu menghasilkan Customer; akun operator dibuat oleh Owner.

| Peran | Yang dapat dilakukan |
| --- | --- |
| Owner | Memeriksa pembayaran, memutuskan pembatalan, mengelola semua produk dan pengguna, mengubah pengaturan, serta membaca laporan keuangan dan jejak audit |
| Operator Penerbangan, Hotel, atau Tur | Mengelola produk sendiri sesuai jenisnya, melihat pesanan yang ditugaskan, dan mengajukan pembatalan |
| Customer | Mencari produk, memesan, mengunggah bukti bayar, dan membatalkan atau mengajukan pembatalan |

## Alur booking

```mermaid
stateDiagram-v2
    state "Menunggu pembayaran" as bayar
    state "Menunggu validasi" as validasi
    state "Terkonfirmasi" as konfirmasi
    state "Selesai" as selesai
    state "Kedaluwarsa" as kedaluwarsa
    state "Dibatalkan" as batal
    [*] --> bayar
    bayar --> validasi: bukti bayar diunggah
    bayar --> kedaluwarsa: lewat batas waktu
    bayar --> batal: customer membatalkan
    validasi --> bayar: bukti ditolak
    validasi --> konfirmasi: bukti disetujui
    validasi --> batal: Owner menyetujui pembatalan
    konfirmasi --> batal: Owner menyetujui pembatalan
    konfirmasi --> selesai: perjalanan lewat
```

Stok ditahan sejak booking dibuat dan dikembalikan ketika booking kedaluwarsa atau dibatalkan. Batas waktu pembayaran bawaannya 60 menit dan dapat diubah di halaman Pengaturan; hitungannya berhenti begitu bukti bayar diunggah. Bila bukti ditolak, customer mendapat batas waktu baru.

Pembatalan dari operator hanya mengenai produk miliknya, sedangkan produk lain dalam booking yang sama tetap berlaku. Bila operator membatalkan seluruh penerbangan atau keberangkatan tur, penjualannya dihentikan, pesanan terkonfirmasi diajukan ke Owner, pesanan yang menunggu validasi ditandai, dan booking yang belum dibayar dibatalkan seluruhnya.

## Instalasi di XAMPP

Aplikasi memerlukan PHP 8.4.1 atau yang lebih baru dalam seri 8.4, Composer, dan MariaDB. Jalankan Apache dan MySQL dari XAMPP Control Panel, lalu buat basis data kosong bernama `travel_reservation` lewat phpMyAdmin. Setelah itu jalankan perintah berikut di terminal.

```bash
git clone https://github.com/bomoioi-hub/travel-reservation.git
cd travel-reservation
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Di Linux atau macOS, ganti `copy` dengan `cp`. Aplikasi terbuka di `http://localhost:8000`.

Password akun Owner dibuat acak dan hanya ditampilkan sekali oleh `migrate --seed`, jadi catat saat itu juga. Untuk menentukannya sendiri, isi `OWNER_EMAIL` dan `OWNER_PASSWORD` di `.env` sebelum menjalankan perintah tersebut.

Selama `APP_ENV=local`, seeder juga membuat produk contoh dan akun demo di bawah ini. Semuanya memakai password `password`.

| Email | Peran |
| --- | --- |
| `customer@example.com` | Customer |
| `penerbangan@example.com` | Operator Penerbangan |
| `hotel@example.com` | Operator Hotel |
| `tur@example.com` | Operator Tur |

Pada pemasangan tanpa data contoh, pemesanan tetap tertutup sampai Owner mengisi rekening pembayaran di halaman Pengaturan.

## Memperbarui

```bash
git pull
composer install
php artisan migrate --seed
```

Seeder aman dijalankan ulang. Pengaturan, akun, dan produk yang sudah ada tidak ditimpa.

## Email

Bawaannya email hanya ditulis ke `storage/logs/laravel.log`. Untuk mengirim sungguhan, ubah `MAIL_MAILER` menjadi `smtp` di `.env`, lalu isi `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS`. Isi `APP_URL` dengan alamat situs yang sebenarnya, karena alamat itu dipakai pada tautan email dari penjadwal.

Gangguan server email tidak menggagalkan booking; galatnya dicatat di log.

## Pemasangan di server

Gunakan `APP_ENV=production` dan `APP_DEBUG=false`, dan arahkan akar situs ke folder `public`. Pastikan akun demo tidak ikut terpasang. Bila aplikasi berada di belakang reverse proxy, isi `TRUSTED_PROXIES` dengan alamat proxy tersebut.

Jalankan penjadwal Laravel setiap menit agar booking yang lewat batas ditutup tepat waktu:

```cron
* * * * * cd /lokasi/travel-reservation && php artisan schedule:run >> /dev/null 2>&1
```

Tanpa penjadwal, booking tersebut baru ditutup ketika halaman katalog, keranjang, dasbor, atau booking dibuka.

## Pengujian

```bash
php artisan test
```

Pengujian memakai SQLite di memori, sehingga data di MariaDB tidak tersentuh. Ekstensi `pdo_sqlite` perlu aktif di `php.ini`.

## Batasan

Aplikasi ini tidak terhubung ke maskapai atau GDS. Data penerbangan dimasukkan oleh operator, dan konfirmasi booking bukan tiket resmi maskapai. Pengembalian dana dilakukan di luar aplikasi, sehingga laporan keuangan mencatat nilai produk yang dibatalkan, bukan jumlah dana yang sudah dikembalikan.
