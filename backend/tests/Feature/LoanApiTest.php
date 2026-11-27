<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Satu tes (atau kelompok kecil) per acceptance criteria di PRD.md.
 * Data pinjaman awal dibuat lewat DB::table supaya tes tidak bergantung pada kode fitur.
 */
class LoanApiTest extends TestCase
{
    use RefreshDatabase;

    private function ownBook(User $user, string $status = 'done'): Book
    {
        return Book::factory()->create(['user_id' => $user->id, 'status' => $status]);
    }

    private function insertLoan(Book $book, string $dueOn, string $borrower = 'Sinta'): void
    {
        DB::table('loans')->insert([
            'book_id' => $book->id,
            'borrower_name' => $borrower,
            'loaned_on' => now()->toDateString(),
            'due_on' => $dueOn,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function due(int $days): string
    {
        return now()->addDays($days)->toDateString();
    }

    public function test_loan_endpoints_require_token(): void
    {
        $this->postJson('/api/books/1/loan', [])->assertUnauthorized();
        $this->deleteJson('/api/books/1/loan')->assertUnauthorized();
        $this->getJson('/api/loans')->assertUnauthorized();
    }

    // AC1: buku berstatus want tidak boleh dipinjamkan.
    public function test_ac1_want_book_cannot_be_loaned(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $book = $this->ownBook($user, 'want');

        $this->postJson("/api/books/{$book->id}/loan", ['borrower_name' => 'Sinta', 'due_on' => $this->due(7)])
            ->assertStatus(422);
        $this->assertDatabaseCount('loans', 0);
    }

    public function test_ac1_reading_and_done_books_can_be_loaned(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (['reading', 'done'] as $status) {
            $book = $this->ownBook($user, $status);
            $this->postJson("/api/books/{$book->id}/loan", ['borrower_name' => 'Sinta', 'due_on' => $this->due(7)])
                ->assertCreated()
                ->assertJsonPath('book_id', $book->id)
                ->assertJsonPath('borrower_name', 'Sinta')
                ->assertJsonPath('loaned_on', now()->toDateString());
        }
    }

    // AC2: buku yang sedang dipinjam tidak bisa dipinjamkan lagi.
    public function test_ac2_already_loaned_book_returns_409(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $book = $this->ownBook($user);
        $this->insertLoan($book, $this->due(5));

        $this->postJson("/api/books/{$book->id}/loan", ['borrower_name' => 'Budi', 'due_on' => $this->due(7)])
            ->assertStatus(409);
        $this->assertDatabaseCount('loans', 1);
    }

    // AC3: jatuh tempo maksimal 30 hari dari hari ini, tidak boleh sebelum hari ini.
    public function test_ac3_due_date_boundaries(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $tooFar = $this->ownBook($user);
        $this->postJson("/api/books/{$tooFar->id}/loan", ['borrower_name' => 'Sinta', 'due_on' => $this->due(31)])
            ->assertStatus(422);

        $past = $this->ownBook($user);
        $this->postJson("/api/books/{$past->id}/loan", ['borrower_name' => 'Sinta', 'due_on' => $this->due(-1)])
            ->assertStatus(422);

        $limit = $this->ownBook($user);
        $this->postJson("/api/books/{$limit->id}/loan", ['borrower_name' => 'Sinta', 'due_on' => $this->due(30)])
            ->assertCreated();

        $this->assertDatabaseCount('loans', 1);
    }

    public function test_ac3_borrower_name_is_required(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $book = $this->ownBook($user);

        $this->postJson("/api/books/{$book->id}/loan", ['due_on' => $this->due(7)])->assertStatus(422);
    }

    // AC4: buku milik user lain => 404, tidak ada pinjaman dibuat.
    public function test_ac4_other_users_book_returns_404(): void
    {
        $owner = User::factory()->create();
        $book = $this->ownBook($owner);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/books/{$book->id}/loan", ['borrower_name' => 'Sinta', 'due_on' => $this->due(7)])
            ->assertNotFound();
        $this->assertDatabaseCount('loans', 0);

        // Pemilik sebenarnya bisa (membuktikan 404 tadi karena kepemilikan, bukan karena route tidak ada).
        Sanctum::actingAs($owner);
        $this->postJson("/api/books/{$book->id}/loan", ['borrower_name' => 'Sinta', 'due_on' => $this->due(7)])
            ->assertCreated();
    }

    // AC5: pengembalian menghapus pinjaman; buku bisa dipinjamkan lagi.
    public function test_ac5_return_then_loan_again(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $book = $this->ownBook($user);
        $this->insertLoan($book, $this->due(5));

        $this->deleteJson("/api/books/{$book->id}/loan")->assertOk();
        $this->assertDatabaseCount('loans', 0);

        $this->postJson("/api/books/{$book->id}/loan", ['borrower_name' => 'Budi', 'due_on' => $this->due(10)])
            ->assertCreated();
    }

    public function test_ac5_return_book_not_on_loan_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $book = $this->ownBook($user);
        $this->insertLoan($book, $this->due(5));

        $this->deleteJson("/api/books/{$book->id}/loan")->assertOk();
        // Sudah dikembalikan, jadi tidak sedang dipinjam lagi.
        $this->deleteJson("/api/books/{$book->id}/loan")->assertNotFound();
    }

    public function test_ac5_cannot_return_other_users_loan(): void
    {
        $owner = User::factory()->create();
        $book = $this->ownBook($owner);
        $this->insertLoan($book, $this->due(5));
        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson("/api/books/{$book->id}/loan")->assertNotFound();
        $this->assertDatabaseCount('loans', 1);

        // Pemilik bisa mengembalikan (membuktikan 404 tadi karena kepemilikan).
        Sanctum::actingAs($owner);
        $this->deleteJson("/api/books/{$book->id}/loan")->assertOk();
        $this->assertDatabaseCount('loans', 0);
    }

    // AC6: daftar hanya pinjaman user login, urut jatuh tempo terdekat, memuat judul buku.
    public function test_ac6_list_is_own_only_sorted_with_title(): void
    {
        $user = User::factory()->create();
        $later = Book::factory()->create(['user_id' => $user->id, 'status' => 'done', 'title' => 'Buku Lama']);
        $sooner = Book::factory()->create(['user_id' => $user->id, 'status' => 'done', 'title' => 'Buku Cepat']);
        $this->insertLoan($later, $this->due(20));
        $this->insertLoan($sooner, $this->due(3));

        $other = User::factory()->create();
        $this->insertLoan($this->ownBook($other), $this->due(1));

        Sanctum::actingAs($user);

        $this->getJson('/api/loans')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.book_title', 'Buku Cepat')
            ->assertJsonPath('1.book_title', 'Buku Lama');
    }
}
