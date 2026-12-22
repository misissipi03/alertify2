<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Account;

class ChatMessage extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'message',
        'sender_type',
        'read'
    ];

    /**
     * Get the user that this message belongs to.
     */
    public function user()
    {
        return $this->belongsTo(Account::class, 'user_id');
    }
}