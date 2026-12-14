<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('pic_invites', function (Blueprint $table) {
            $table->id();
            $table->char('key_hash', 64)->unique();
            $table->foreignId('perangkat_daerah_id')->constrained()->restrictOnDelete();
            $table->timestamp('valid_until');
            $table->timestamp('used_at')->nullable();
            $table->string('result', 20)->nullable(); // accepted | declined
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('pic_id')->nullable()->constrained('pics')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pic_invites');
    }
};
