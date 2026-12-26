<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdModeration extends Model
{
    public const ACTIONS = [
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'taken_down' => 'Taken down',
    ];

    public const REASONS = [
        'Spam or duplicate',
        'Wrong category',
        'Bad or misleading photos',
        'Wrong or missing information',
        'Prohibited item',
        'Other',
    ];

    protected $fillable = ['advertisement_id', 'moderator_id', 'ad_title', 'action', 'reason', 'note'];

    public function advertisement(){
        return $this->belongsTo(Advertisement::class);
    }

    public function moderator(){
        return $this->belongsTo(User::class, 'moderator_id');
    }
}
