<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory;

    protected $table = 'comments';

    protected $fillable = [
        'user_id',
        'comment',
        'live_id'
    ];

    /**
     * Relation method get info of user.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Relation method get info of live.
     */
    public function live()
    {
        return $this->belongsTo(Live::class, 'live_id', 'id');
    }
}
