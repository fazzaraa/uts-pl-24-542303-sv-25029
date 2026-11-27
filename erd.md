# ERD: Peminjaman Buku

Fitur ini menambah **satu tabel**, `loans`. Tabel `users` dan `books` tidak berubah.

```mermaid
erDiagram
    users ||--o{ books : "memiliki"
    books ||--o| loans : "sedang dipinjam"

    users {
        bigint id PK
        string email UK
    }
    books {
        bigint id PK
        bigint user_id FK
        string title
        string status "want | reading | done"
    }
    loans {
        bigint id PK
        bigint book_id FK, UK
        string borrower_name "NOT NULL, maks 100"
        date loaned_on "NOT NULL"
        date due_on "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }
```

## Tabel `loans`

| Kolom           | Tipe            | Null | Constraint                                          |
|-----------------|-----------------|------|-----------------------------------------------------|
| `id`            | bigint unsigned | tidak | primary key                                        |
| `book_id`       | bigint unsigned | tidak | foreign key ke `books.id`, **unique**, `ON DELETE CASCADE` |
| `borrower_name` | varchar(100)    | tidak | -                                                   |
| `loaned_on`     | date            | tidak | -                                                   |
| `due_on`        | date            | tidak | -                                                   |
| `created_at`, `updated_at` | timestamp | ya | diisi Laravel                                  |

## Relasi

- `users` 1 : N `books` (sudah ada). Pemilik pinjaman ditentukan lewat bukunya
  (`loans.book_id` -> `books.user_id`), jadi `loans` tidak menyimpan `user_id` lagi.
- `books` 1 : 0..1 `loans`. Sebuah buku punya paling banyak satu catatan pinjaman.

## Aturan yang ditegakkan di database

| Aturan (PRD)                                         | Ditegakkan oleh                                   |
|------------------------------------------------------|---------------------------------------------------|
| Satu buku hanya bisa punya satu pinjaman (AC 2)      | `UNIQUE(book_id)`: insert kedua gagal di database |
| Pinjaman harus menunjuk buku yang ada                | foreign key `book_id`                             |
| Bukunya dihapus, pinjamannya ikut hilang             | `ON DELETE CASCADE`                               |
| Nama peminjam, tanggal pinjam, jatuh tempo wajib ada | `NOT NULL`                                        |

## Aturan yang ditegakkan di aplikasi (tidak bisa oleh database)

| Aturan (PRD)                                            | Alasan                                                   |
|---------------------------------------------------------|----------------------------------------------------------|
| Buku berstatus `want` tidak boleh dipinjamkan (AC 1)    | status ada di tabel `books`, bukan di `loans`            |
| Jatuh tempo antara hari ini dan hari ini + 30 hari (AC 3) | bergantung pada tanggal hari ini, bukan isi tabel      |
| Hanya pemilik buku yang boleh mencatat pinjaman (AC 4)  | bergantung pada pengguna yang sedang login               |

## Keputusan: pinjaman yang dikembalikan dihapus

Karena riwayat tidak termasuk cakupan (lihat PRD), mengembalikan buku
**menghapus** baris `loans`. Dengan begitu `UNIQUE(book_id)` cukup untuk
menjamin satu pinjaman per buku, tanpa kolom `returned_on` dan tanpa trik
tambahan untuk mengecualikan pinjaman yang sudah selesai.
