<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('nickname')->nullable()->unique();
            $table->integer('karma')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamp('seen_at')->useCurrent();
            $table->string('legacy');
            $table->rememberToken();
            $table->softDeletes();
        });

        Schema::create('drafts', function (Blueprint $table) {
            $table->id();
        });
    }
};
