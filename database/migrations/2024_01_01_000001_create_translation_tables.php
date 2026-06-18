<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('translation_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key', 255)->unique();
            $table->string('description', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('translation_key_id')->constrained()->cascadeOnDelete();
            $table->foreignId('language_id')->constrained()->cascadeOnDelete();
            $table->text('content');
            $table->timestamps();

            $table->unique(['translation_key_id', 'language_id']);
            $table->index('language_id');
            $table->index('updated_at');
        });

        Schema::create('translation_key_tag', function (Blueprint $table) {
            $table->foreignId('translation_key_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();

            $table->primary(['translation_key_id', 'tag_id']);
            $table->index('tag_id');
        });

        Schema::create('export_versions', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 10);
            $table->unsignedBigInteger('version')->default(1);
            $table->timestamp('last_updated_at')->useCurrent();
            $table->timestamps();

            $table->unique('locale');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_versions');
        Schema::dropIfExists('translation_key_tag');
        Schema::dropIfExists('translations');
        Schema::dropIfExists('translation_keys');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('languages');
    }
};
