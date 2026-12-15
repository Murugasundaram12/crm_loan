<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExtraWork extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'extra_works';

    protected $primaryKey = 'extra_id';

    protected $fillable = [
        'user_id',
        'date',
        'extra_work',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function scopeForUser($query, ?User $user = null)
    {
        if (! $user || $user->isAdmin() || $user->isSuperAdmin()) {
            return $query;
        }

        return $query->where('user_id', $user->id);
    }
}
