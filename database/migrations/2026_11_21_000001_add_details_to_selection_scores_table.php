<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('selection_scores', function (Blueprint $table) {
            $table->decimal('score', 5, 2)->nullable()->change();
            $table->decimal('raw_score', 5, 2)->nullable()->after('score');
            $table->decimal('laps', 5, 2)->nullable()->after('raw_score');
            $table->string('extra_distance', 50)->nullable()->after('laps');
            $table->string('result_text', 50)->nullable()->after('extra_distance');
            $table->text('notes')->nullable()->after('result_text');
        });
    }

    public function down(): void
    {
        Schema::table('selection_scores', function (Blueprint $table) {
            $table->decimal('score', 5, 2)->nullable(false)->change();
            $table->dropColumn(['raw_score', 'laps', 'extra_distance', 'result_text', 'notes']);
        });
    }
};
