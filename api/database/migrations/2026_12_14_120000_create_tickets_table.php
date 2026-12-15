<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->unsignedInteger('ticket_sequence')->default(0)->after('timezone');
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number')->comment('Human-friendly number, sequential per workspace (#1, #2...)');
            $table->string('subject');
            $table->string('status', 20)->default('open');
            $table->string('priority', 20)->default('normal');
            $table->string('channel', 20)->default('web');
            $table->foreignId('contact_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('solved_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'number']);
            // The inbox lists active tickets per workspace, newest first, often filtered by assignee.
            $table->index(['workspace_id', 'status', 'created_at']);
            $table->index(['workspace_id', 'assignee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');

        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn('ticket_sequence');
        });
    }
};
