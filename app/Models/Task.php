<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Task extends Model
{
    use HasUuids;

    protected $fillable = [
        'title', 
        'description', 
        'due_date', 
        'position', 
        'board_id'
    ];

    // Ang task ay kabilang sa isang board
    public function board()
    {
        return $this->belongsTo(Board::class);
    }
}
