<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('war_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('war_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('character_id')->index();
            $table->string('name');
            $table->unsignedInteger('guild_id')->nullable(); // null = no guild
            $table->string('guild_name')->nullable(); // can be no name even with a guild
            $table->unsignedTinyInteger('faction_id');
            $table->unsignedTinyInteger('class_id'); // 1 warrior, 2 archer, 3 mage
            $table->unsignedSmallInteger('position'); // order on the game site
            $table->unsignedInteger('score'); // offense + support scores
            $table->unsignedInteger('offense');
            $table->unsignedInteger('support');
            $table->unsignedInteger('kills');
            $table->unsignedInteger('deaths');
            $table->unsignedInteger('assists');
            $table->unsignedInteger('bases');
            $table->unsignedInteger('tanking');
            $table->unique(['war_id', 'character_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('war_players');
    }
};
