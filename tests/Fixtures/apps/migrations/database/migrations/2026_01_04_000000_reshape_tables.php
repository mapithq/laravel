<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('authors', 'writers');
        Schema::dropIfExists('drafts');

        Schema::table('writers', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignIdFor(\App\Models\Team::class)->constrained();
        });

        Schema::connection('reporting')->create('stats', function (Blueprint $table) {
            $table->id();
        });
    }
};
