<?php

use App\Models\NotificationTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The words first: a shop with other columns stops here, before a table is made.
        NotificationTemplate::firstOrNew(['key' => 'bxregions_number'])->forceFill(['subject' => 'Your VAT number is no longer valid', 'body' => "# Your VAT number\n\nThe register of the EU says that **{{ \$number }}** is no longer valid. From now on your bills have tax on them again.\n\nIs that a mistake? Put the number in again.\n\n<div class=\"action\">\n<a class=\"button button-blue\" href=\"{{ route('bxregions.mine') }}\">\nLook at it\n</a>\n</div>", 'enabled' => true, 'mail_enabled' => 'choice_on', 'in_app_enabled' => 'choice_on', 'in_app_title' => 'Your VAT number is no longer valid', 'in_app_body' => 'Your bills have tax on them again.', 'in_app_url' => '{{ route("bxregions.mine") }}', 'edit_preference_message' => 'Tell me when my VAT number is no longer valid'])->save();
        Schema::create('ext_bloxent_regions_regions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->json('countries');
            $table->string('currency', 3)->nullable();
            $table->string('language', 8)->nullable();
            $table->boolean('closed')->default(false);
            $table->json('without')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_regions_papers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('says', 500)->nullable();
            $table->json('products')->nullable();
            $table->boolean('consumers')->default(false);
            $table->boolean('again')->default(false);
            $table->boolean('is_on')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
        // What people agreed to must stay readable, whatever is written later.
        Schema::create('ext_bloxent_regions_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paper_id')->constrained('ext_bloxent_regions_papers')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->mediumText('body')->nullable();
            $table->string('link', 500)->nullable();
            $table->timestamps();
            $table->unique(['paper_id', 'number']);
        });
        Schema::create('ext_bloxent_regions_yes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('version_id')->constrained('ext_bloxent_regions_versions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('says', 500);
            $table->dateTime('at');
            $table->index(['user_id', 'version_id']);
        });
        Schema::create('ext_bloxent_regions_businesses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('country', 2);
            $table->string('number', 20);
            $table->string('state', 5)->default('wait');
            $table->string('name', 255)->nullable();
            $table->string('proof', 40)->nullable();
            $table->dateTime('good_at')->nullable();
            $table->dateTime('asked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_regions_proofs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('country', 2)->nullable();
            $table->string('seen', 2)->nullable();
            $table->string('number', 20)->nullable();
            $table->string('proof', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['proofs', 'businesses', 'yes', 'versions', 'papers', 'regions'] as $one) {
            Schema::dropIfExists("ext_bloxent_regions_$one");
        }
        NotificationTemplate::where('key', 'bxregions_number')->delete();
    }
};
