<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->foreignId('editor_id')->nullable()->constrained('authors')->nullOnDelete();
            $table->unsignedBigInteger('publisher_id');
            $table->foreign('publisher_id')
                ->references('id')
                ->on('publishers')
                ->onDelete('restrict');
            $table->morphs('subject');
            $table->string($this->dynamicName());
            $table->timestamps();
        });
    }
};
