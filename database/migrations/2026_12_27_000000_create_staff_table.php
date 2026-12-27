<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Login, name and role stay in "users"; this holds the staff-only details
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('job_title')->nullable();
            $table->string('phone')->nullable();
            $table->json('permissions');
            $table->timestamps();
        });

        // Existing admins and moderators keep the pages they can open today
        DB::table('users')
            ->whereIn('role_id', DB::table('role')->whereIn('slug', ['admin', 'moderator'])->select('id'))
            ->orderBy('id')
            ->pluck('id')
            ->each(fn ($id) => DB::table('staff')->insert([
                'user_id' => $id,
                'permissions' => json_encode(['moderation', 'reports', 'history']),
                'created_at' => now(),
                'updated_at' => now(),
            ]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
