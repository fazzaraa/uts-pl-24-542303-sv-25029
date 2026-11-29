# plan.md — Fitur Peminjaman Buku

Dokumen ini ditulis **sebelum** kode. Satu langkah = tepat satu commit, urutan commit di
`git log` harus sama dengan urutan di bawah. Dokumen acuan: `PRD.md`, `erd.md`, `openapi.yaml`
(ketiganya sudah di-commit lebih dulu sebagai langkah persiapan).

Perintah verifikasi untuk semua langkah backend: `cd backend && php artisan test`.

## Langkah 1 — Tes dulu (merah)
- **Commit:** `test: tes acceptance criteria peminjaman (merah)`
- **Isi:** `backend/tests/Feature/LoanApiTest.php` berisi tes untuk AC1–AC6 PRD. Belum ada kode fitur.
- **Selesai kalau:** `php artisan test` menjalankan tes baru dan semuanya GAGAL (merah) karena
  endpoint/model belum ada; tes lama tetap hijau.
- **Gagal kalau:** ada tes baru yang hijau tanpa kode fitur (berarti tesnya tidak menguji apa-apa).

## Langkah 2 — Pinjamkan buku (POST /api/books/{book}/loan)
- **Commit:** `feat(loan): endpoint pinjamkan buku`
- **Isi:** model `Loan` + relasi `Book::loan()`, `LoanController@store`, route POST.
  Aturan: status `want` ditolak 422, buku sudah dipinjam 409, `due_on` hari ini..+30 hari
  (selain itu 422), buku orang lain 404, `loaned_on` diisi server.
- **Selesai kalau:** tes AC1, AC2, AC3, AC4 hijau tanpa mengubah file tes.
- **Gagal kalau:** salah satunya merah, atau file tes ikut berubah di commit ini.

## Langkah 3 — Kembalikan buku (DELETE /api/books/{book}/loan)
- **Commit:** `feat(loan): endpoint kembalikan buku`
- **Isi:** `LoanController@destroy` + route DELETE (hapus baris pinjaman).
- **Selesai kalau:** tes AC5 hijau (kembalikan 200, bisa dipinjamkan lagi 201,
  buku tidak sedang dipinjam 404); AC1–AC4 tetap hijau.
- **Gagal kalau:** ada tes sebelumnya yang jadi merah.

## Langkah 4 — Daftar pinjaman (GET /api/loans)
- **Commit:** `feat(loan): endpoint daftar pinjaman`
- **Isi:** `LoanController@index`: hanya pinjaman buku milik user login, urut `due_on` terdekat,
  menyertakan `book_title`.
- **Selesai kalau:** tes AC6 hijau; seluruh `php artisan test` hijau.
- **Gagal kalau:** pinjaman user lain ikut muncul atau urutan salah.

## Langkah 5 — Tampilan frontend
- **Commit:** `feat(frontend): form pinjam, daftar pinjaman, tombol kembalikan`
- **Isi:** `frontend/src/api.js` dan `BooksView.vue`: tombol "Pinjamkan" (nama + tanggal jatuh
  tempo), daftar pinjaman aktif, tombol "Kembalikan", pesan error 409/422 tampil ke pengguna.
- **Selesai kalau:** `docker compose up -d --build`, lalu di browser: pinjamkan buku, buku muncul
  di daftar, pinjamkan lagi ditolak dengan pesan, kembalikan, bisa dipinjamkan lagi.
  Job CI `Frontend (Vue build)` hijau.
- **Gagal kalau:** build gagal atau salah satu alur di atas tidak berjalan di browser.
