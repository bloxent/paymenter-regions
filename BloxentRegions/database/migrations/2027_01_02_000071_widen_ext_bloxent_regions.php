<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_regions_areas', function (Blueprint $table): void {
            $table->id();
            $table->string('country', 2);
            $table->string('code', 10)->default('');
            $table->string('name', 100);
            $table->json('parts')->nullable();
            $table->decimal('goal', 14, 2)->nullable();
            $table->timestamps();
            $table->unique(['country', 'code']);
        });
        Schema::create('ext_bloxent_regions_people', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('ext_bloxent_regions_areas')->nullOnDelete();
            $table->boolean('without')->default(false);
            $table->string('why', 250)->nullable();
            $table->date('until')->nullable();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_regions_rates', function (Blueprint $table): void {
            $table->string('code', 3)->primary();
            $table->decimal('rate', 20, 8);
            $table->date('day');
        });
        Schema::create('ext_bloxent_regions_follows', function (Blueprint $table): void {
            $table->id();
            $table->string('from', 3);
            $table->string('to', 3)->unique();
            $table->decimal('own', 20, 8)->nullable();
            $table->decimal('extra', 6, 2)->default(0);
            $table->string('ending', 4)->nullable();
            $table->string('every', 5)->default('day');
            $table->decimal('step', 5, 2)->default(1);
            $table->boolean('is_on')->default(true);
            $table->decimal('rate', 20, 8)->nullable();
            $table->string('state', 10)->default('new');
            $table->unsignedInteger('many')->default(0);
            $table->dateTime('looked_at')->nullable();
            $table->dateTime('moved_at')->nullable();
            $table->timestamps();
        });
        // What we wrote ourselves. A price that differs was changed by a person and stays.
        Schema::create('ext_bloxent_regions_written', function (Blueprint $table): void {
            $table->foreignId('price_id')->primary()->constrained('prices')->cascadeOnDelete();
            $table->decimal('price', 20, 2)->nullable();
            $table->decimal('setup_fee', 20, 2)->nullable();
        });
    }

    public function down(): void
    {
        foreach (['written', 'follows', 'rates', 'people', 'areas'] as $one) {
            Schema::dropIfExists("ext_bloxent_regions_$one");
        }
    }
};
