<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wars', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary(); // war start in ms since 1970 (UTC) (the war's identity)
            $table->string('slug')->unique(); // game date and hour, like: 2026-11-29-20
            $table->dateTime('game_time'); // start in game time (KSA, +03:00)
            $table->date('game_date');
            $table->unsignedSmallInteger('total_players');
            $table->unsignedTinyInteger('winner_faction')->nullable(); // 0 light, 1 dark, 2 chaos, null = not known
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wars');
    }
};
