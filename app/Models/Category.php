<?php

namespace App\Models;

use App\Models\Concerns\HasChildren;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasChildren;

    protected $fillable = ['name','slug','parent_id'];

    public function advertisements()
    {
        return $this->hasMany(Advertisement::class);
    }

    /** Live ads only: the ones visitors can see. */
    public function activeAds()
    {
        return $this->advertisements()->where('status', 'active');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }
}
