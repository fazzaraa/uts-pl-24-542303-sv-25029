<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    private const MAX_DAYS = 30;

    /** Buku selalu dibatasi milik user yang login; milik orang lain => 404. */
    private function findOwned(Request $request, int $id): Book
    {
        return $request->user()->books()->findOrFail($id);
    }

    public function index(Request $request): JsonResponse
    {
        // Hanya pinjaman atas buku milik user login (join ke books), jatuh tempo terdekat dulu.
        $loans = Loan::query()
            ->join('books', 'books.id', '=', 'loans.book_id')
            ->where('books.user_id', $request->user()->id)
            ->orderBy('loans.due_on')
            ->orderBy('loans.id')
            ->get(['loans.*', 'books.title as book_title']);

        return response()->json($loans);
    }

    public function store(Request $request, int $book): JsonResponse
    {
        $book = $this->findOwned($request, $book);

        $data = $request->validate([
            'borrower_name' => ['required', 'string', 'max:100'],
            'due_on' => ['required', 'date_format:Y-m-d'],
        ]);

        // Aturan bisnis di aplikasi (lihat erd.md): jatuh tempo hari ini .. hari ini + 30 hari.
        $today = Carbon::today();
        $dueOn = Carbon::createFromFormat('!Y-m-d', $data['due_on']);
        if ($dueOn->lt($today) || $dueOn->gt($today->copy()->addDays(self::MAX_DAYS))) {
            throw ValidationException::withMessages([
                'due_on' => 'Jatuh tempo harus antara hari ini dan '.self::MAX_DAYS.' hari ke depan.',
            ]);
        }

        // Aturan bisnis: buku yang belum dimiliki (want) tidak bisa dipinjamkan.
        if ($book->status === 'want') {
            throw ValidationException::withMessages([
                'book' => 'Buku berstatus want belum dimiliki, tidak bisa dipinjamkan.',
            ]);
        }

        try {
            // UNIQUE(book_id) di database menjaga satu buku hanya satu pinjaman aktif,
            // termasuk kalau dua request datang bersamaan.
            $loan = $book->loan()->create([
                'borrower_name' => $data['borrower_name'],
                'loaned_on' => $today,
                'due_on' => $dueOn,
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'Buku sedang dipinjam.'], 409);
        }

        // Hanya id; nama peminjam tidak dicatat di log.
        Log::info('loan.created', [
            'actor' => $request->user()->id,
            'action' => 'meminjamkan buku',
            'cause' => 'pengguna meminjamkan bukunya ke orang lain',
            'book_id' => $book->id,
            'loan_id' => $loan->id,
        ]);

        return response()->json($loan, 201);
    }

    public function destroy(Request $request, int $book): JsonResponse
    {
        $book = $this->findOwned($request, $book);
        $loan = $book->loan;

        if ($loan === null) {
            return response()->json(['message' => 'Buku tidak sedang dipinjam.'], 404);
        }

        // Pengembalian = baris pinjaman dihapus (riwayat tidak disimpan, lihat PRD.md).
        $loan->delete();

        Log::info('loan.returned', [
            'actor' => $request->user()->id,
            'action' => 'menandai buku dikembalikan',
            'cause' => 'pengguna menandai pinjaman selesai',
            'book_id' => $book->id,
        ]);

        return response()->json(['message' => 'Buku dikembalikan.']);
    }
}
