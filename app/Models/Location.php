<?php

namespace App\Models;

use App\Models\Concerns\HasChildren;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasChildren;

    protected $fillable = ['name', 'slug', 'parent_id'];

    public function advertisements()
    {
        return $this->hasMany(Advertisement::class);
    }

    public function children()
    {
        return $this->hasMany(Location::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }
}
