<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Push extends Model
{
    const TYPE_WAIT = 'wait';
    const TYPE_DONE = 'done';
    const TYPE_FAIL = 'fail';

    use HasFactory;

    protected $table = 'pushes';

    protected $fillable = [
        'title',
        'content',
        'status',
        'user_id'
    ];

    /**
     *  Method relation ship to user table.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
