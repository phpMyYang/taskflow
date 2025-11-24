<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_user', function (Blueprint $table) {
            $table->id(); // Standard ID for the pivot record itself
            $table->foreignUuid('project_id')->constrained()->cascadeOnDelete(); // Bridge to Project
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete(); // Bridge to User
            $table->string('role')->default('member'); // Admin or Member 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_user');
    }
};
