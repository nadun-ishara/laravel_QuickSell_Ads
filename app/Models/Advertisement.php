<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\AdImage;

class Advertisement extends Model
{
    use HasFactory;

    /** Sri Lankan numbers such as 077 123 4567 or +94 77 123 4567 */
    public const PHONE_RULES = ['required', 'string', 'max:20', 'regex:/^(?:0|\+?94)[ -]?[1-9](?:[ -]?[0-9]){8}$/'];

    public const PHONE_MESSAGE = 'Please enter a valid phone number, for example 077 123 4567.';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'price',
        'is_negotiable',
        'status',
        'user_id',
        'category_id',
        'location_id',
        'published_at',
        'phone',
    ];

    /** Link that opens the phone's dialer. */
    public function phoneLink(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', $this->phone);
    }

    public function images(){
        return $this->hasMany(AdImage::class);
    }
    public function category(){
        return $this->belongsTo(Category::class);
    }
    public function location(){
        return $this->belongsTo(Location::class);
    }
    public function user(){
        return $this->belongsTo(User::class);
    }
    public function moderations(){
        return $this->hasMany(AdModeration::class);
    }
    public function reports(){
        return $this->hasMany(AdReport::class);
    }
    public function openReports(){
        return $this->reports()->open();
    }

    /** Case-insensitive search by ad title, seller name or seller email. */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $query->when($term, fn ($query) => $query->where(fn ($query) => $query
            ->whereLike('title', "%{$term}%")
            ->orWhereHas('user', fn ($user) => $user->search($term))));
    }

    public function resolveReports(User $resolver): void
    {
        $this->openReports()->update(['resolved_at' => now(), 'resolved_by' => $resolver->id]);
    }
}
