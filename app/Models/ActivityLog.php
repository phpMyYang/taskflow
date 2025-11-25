<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'description'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Helper para mabilis mag-log (Static Function)
    public static function record($userId, $action, $description)
    {
        self::create([
            'user_id' => $userId,
            'action' => $action,
            'description' => $description
        ]);
    }
}