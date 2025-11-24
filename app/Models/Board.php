<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Board extends Model
{
    use HasUuids;

    protected $fillable = [
        'name', 
        'project_id'
    ];

    // Ang board ay may maraming tasks
    public function tasks()
    {
        // I-sort natin agad by 'position' para tama ang order pagkinuha
        return $this->hasMany(Task::class)->orderBy('position', 'asc');
    }
}
