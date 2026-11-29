<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            // unique(): satu buku paling banyak punya satu catatan pinjaman.
            // cascadeOnDelete(): bila bukunya dihapus, catatan pinjamannya ikut hilang.
            $table->foreignId('book_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('borrower_name', 100);
            $table->date('loaned_on');
            $table->date('due_on');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
