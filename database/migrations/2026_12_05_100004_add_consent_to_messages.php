<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $t) {
            $t->timestamp('consent_at')->nullable()->after('message');      // visitor agreed to us storing their data
            $t->boolean('marketing_opt_in')->default(false)->after('consent_at'); // optional: other communication
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $t) {
            $t->dropColumn(['consent_at', 'marketing_opt_in']);
        });
    }
};
