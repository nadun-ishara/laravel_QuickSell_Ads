<?php

namespace Tests;

use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;

trait CreatesAds
{
    private function user(string $role = 'user', array $attributes = []): User
    {
        $roleId = Role::firstWhere('slug', $role)?->id
            ?? Role::forceCreate(['name' => ucfirst($role), 'slug' => $role])->id;

        return User::factory()->create(['role_id' => $roleId] + $attributes);
    }

    private function ad(?User $owner = null, array $attributes = []): Advertisement
    {
        return Advertisement::factory()->create($attributes + [
            'user_id' => ($owner ?? $this->user())->id,
            'slug' => uniqid('ad-'),
            'category_id' => Category::firstOrCreate(['slug' => 'vehicles'], ['name' => 'Vehicles'])->id,
            'location_id' => Location::firstOrCreate(['slug' => 'galle'], ['name' => 'Galle'])->id,
        ]);
    }
}
