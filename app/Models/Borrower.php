<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Borrower extends Model
{
    protected $fillable = [
        'identity_number',
        'name',
        'type',
        'department',
        'phone',
        'email',
    ];

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}

