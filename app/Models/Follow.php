<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Follow extends Model
{
    use HasFactory;

    protected $table = 'followings';

    protected $fillable = [
        'user_id',
        'follow_id'
    ];

    /**
     * Relaton method for user.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Relaton method for follower.
     */
    public function follower()
    {
        return $this->belongsTo(User::class, 'follow_id', 'id');
    }
}
