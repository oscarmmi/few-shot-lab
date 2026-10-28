<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classify_jobs', function (Blueprint $table) {
            $table->id();
            $table->text('text');
            $table->string('predicted', 32);
            $table->string('method', 16)->index();
            $table->decimal('score', 7, 6)->default(0);
            $table->foreignId('nearest_example_id')->nullable()->constrained('examples')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classify_jobs');
    }
};
