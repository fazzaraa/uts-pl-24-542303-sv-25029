<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $fillable = ['borrower_name', 'loaned_on', 'due_on'];

    protected function casts(): array
    {
        return [
            'loaned_on' => 'date:Y-m-d',
            'due_on' => 'date:Y-m-d',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
