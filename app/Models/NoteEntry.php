<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoteEntry extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'entry_date',
    ];

    protected $casts = [
        'entry_date' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
