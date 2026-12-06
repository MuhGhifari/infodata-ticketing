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
        Schema::create('sla_policies', function (Blueprint $table) {
            $table->id();
            $table->string('priority')->unique();
            $table->unsignedInteger('amount');
            $table->string('unit');
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('step_templates', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_type');
            $table->unsignedSmallInteger('position');
            $table->string('text');
            $table->timestamps();
            $table->index(['ticket_type', 'position']);
        });

        Schema::create('ticket_code_settings', function (Blueprint $table) {
            $table->id();
            $table->string('pattern', 100)->default('{JENIS}-{NO}');
            $table->unsignedTinyInteger('digits')->default(6);
            $table->json('type_prefixes');
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ticket_counters', function (Blueprint $table) {
            $table->id();
            $table->string('scope_key', 150)->unique();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_counters');
        Schema::dropIfExists('ticket_code_settings');
        Schema::dropIfExists('step_templates');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('sla_policies');
    }
};
