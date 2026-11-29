<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Book extends Model
{
    use HasFactory;

    public const STATUSES = ['want', 'reading', 'done'];

    protected $fillable = ['title', 'author', 'status', 'rating', 'notes'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function loan(): HasOne
    {
        return $this->hasOne(Loan::class);
    }
}
