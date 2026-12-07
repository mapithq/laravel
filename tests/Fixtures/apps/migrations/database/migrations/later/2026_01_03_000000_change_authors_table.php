<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('authors', function (Blueprint $table) {
            $table->string('name', 200)->nullable()->change();
            $table->renameColumn('nickname', 'handle');
            $table->dropColumn(['legacy']);
            $table->string('email')->default('none');
        });
    }
};
