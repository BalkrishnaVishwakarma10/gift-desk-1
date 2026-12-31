<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('rental_sites')->where('status', 'paused')->update(['status' => 'hold']);
        DB::table('rental_sites')->where('status', 'closed')->update(['status' => 'completed']);
    }

    public function down(): void
    {
        DB::table('rental_sites')->where('status', 'hold')->update(['status' => 'paused']);
        DB::table('rental_sites')->where('status', 'completed')->update(['status' => 'closed']);
    }
};
