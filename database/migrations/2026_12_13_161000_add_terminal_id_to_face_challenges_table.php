<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('face_challenges', function (Blueprint $table): void {
            $table->foreignId('terminal_id')
                ->nullable()
                ->after('user_id')
                ->constrained('terminals')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('face_challenges', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('terminal_id');
        });
    }
};
