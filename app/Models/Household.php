<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Household extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'household_user')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }
}
