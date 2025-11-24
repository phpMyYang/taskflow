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

    // Relationship to Members (Many users via 'project_user' pivot table)
    public function members()
    {
        return $this->belongsToMany(User::class, 'project_user')
                    ->withPivot('role') // Include role data
                    ->withTimestamps();
    }

    // Relationship to Boards (One project has many boards)
    public function boards()
    {
        return $this->hasMany(Board::class);
    }
}
