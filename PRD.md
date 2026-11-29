# PRD: Peminjaman Buku

## Masalah

Pemilik koleksi di Pustaka Mini sering lupa buku fisiknya sedang dipinjam siapa
dan kapan harus kembali, sehingga buku terlambat ditagih atau hilang. Saat ini
aplikasi hanya mencatat status baca (`want`, `reading`, `done`), bukan di mana
buku itu berada.

## Penggunanya siapa

Pengguna Pustaka Mini yang sudah login dan punya buku fisik di koleksinya.
Hanya ada satu peran: pemilik buku, yang mencatat pinjaman. Peminjam (teman)
tidak punya akun; cukup dicatat namanya.

## Out of scope

- Peminjam punya akun, atau menerima email/notifikasi pengingat.
- Denda keterlambatan.
- Mengubah atau memperpanjang jatuh tempo (kalau salah, kembalikan lalu catat ulang).
- Riwayat pinjaman: begitu buku dikembalikan, catatannya dihapus.
- Meminjamkan buku milik pengguna lain.

## Acceptance criteria

Istilah: **pinjaman** adalah catatan bahwa satu buku sedang dipinjam;
**dikembalikan** berarti catatan itu dihapus. Tanggal pinjam diisi server
dengan tanggal hari ini. Semua endpoint memerlukan login (tanpa token: 401).

1. Buku berstatus `want` belum dimiliki, jadi mencatat pinjamannya ditolak
   **422**. Buku berstatus `reading` atau `done` diterima.
2. Buku yang sudah punya pinjaman tidak bisa dipinjamkan lagi: ditolak **409**.
3. Jatuh tempo paling lambat **30 hari** sejak tanggal pinjam. Hari ini + 30
   diterima (**201**); hari ini + 31 ditolak **422**. Jatuh tempo sebelum hari
   ini juga ditolak **422**.
4. Buku milik pengguna lain dijawab **404**, sama seperti buku yang tidak ada.
5. Mengembalikan pinjaman yang ada berhasil (**200**), dan setelah itu buku
   itu bisa dipinjamkan lagi (**201**). Mengembalikan buku yang tidak sedang
   dipinjam dijawab **404**.
6. Daftar pinjaman hanya berisi milik pengguna yang login, diurutkan dari
   jatuh tempo terdekat, dan memuat judul bukunya.
