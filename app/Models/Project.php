<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Project extends Model
{
    use HasUuids;

    protected $fillable = [
        'title', 
        'description', 
        'owner_id'
    ];

    // Relationship to Owner (User who created the project)
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    // Relationship to Members (Many-to-Many via Pivot)
    public function members()
    {
        return $this->belongsToMany(User::class, 'project_user')
                    ->withPivot('role', 'status') // <--- IMPORTANTE: DAPAT NANDITO ANG 'status'
                    ->withTimestamps();
    }

    // Relationship to Boards (One project has many boards)
    public function boards()
    {
        return $this->hasMany(Board::class);
    }
}
