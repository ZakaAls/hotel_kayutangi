# Sistem Informasi Reservasi Hotel Kayutangi

Aplikasi web PHP + MySQL (PDO) untuk database `kelompok4_reservasihotel_kayutangi`.

## Cara Menjalankan di Laragon / XAMPP
1. Pastikan **Apache** dan **MySQL** berjalan.
2. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat database bernama `kelompok4_reservasihotel_kayutangi`, lalu import file `kelompok4_reservasihotel_kayutangi.sql`.
3. Ekstrak folder ini ke:
   - **Laragon**: `C:\laragon\www\hotel_kayutangi`
   - **XAMPP**: `C:\xampp\htdocs\hotel_kayutangi`
4. Jika MySQL Anda memiliki password, ubah `$password` di `config/koneksi.php`.
5. Buka browser ke `http://localhost/hotel_kayutangi`.
