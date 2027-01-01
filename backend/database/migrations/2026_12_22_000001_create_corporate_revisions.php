<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('corporate_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('event', 32)->index();
            $table->unsignedBigInteger('actor');
            $table->json('payload');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corporate_revisions');
    }
};
