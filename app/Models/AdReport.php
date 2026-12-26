<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AdReport extends Model
{
    public const REASONS = [
        'Scam or fraud',
        'Already sold',
        'Wrong category',
        'Offensive content',
        'Spam or duplicate',
        'Other',
    ];

    protected $fillable = ['advertisement_id', 'user_id', 'reason', 'details', 'resolved_at', 'resolved_by'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    public function advertisement(){
        return $this->belongsTo(Advertisement::class);
    }

    public function user(){
        return $this->belongsTo(User::class);
    }
}
