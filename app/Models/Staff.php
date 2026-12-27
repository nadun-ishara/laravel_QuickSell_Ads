<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    /**
     * Pages an admin can open or close for each moderator:
     * key => [name, explanation, route]. Admins can always open everything.
     * Dashboard, Users and Staff are not listed because only admins may see them.
     */
    public const PAGES = [
        'moderation' => ['Pending ads', 'Approve or reject new ads', 'admin.moderation.index'],
        'reports' => ['Reported ads', 'Handle reports and take ads down', 'admin.reports.index'],
        'history' => ['History', 'See every moderation decision', 'admin.history.index'],
        'ads' => ['All ads', 'Search all ads and take ads down', 'admin.ads.index'],
        'categories' => ['Categories', 'Add, edit and delete categories', 'categories.index'],
        'locations' => ['Locations', 'Add, edit and delete locations', 'locations.index'],
    ];

    public const DEFAULT_PERMISSIONS = ['moderation', 'reports', 'history'];

    protected $table = 'staff';

    protected $fillable = ['user_id', 'job_title', 'phone', 'permissions'];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }

    public function user(){
        return $this->belongsTo(User::class);
    }
}
