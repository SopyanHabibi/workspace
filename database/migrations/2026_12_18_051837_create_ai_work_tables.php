<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_work_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->text('summary')->nullable();
            $table->json('tasks');
            $table->string('status')->default('pending'); // pending, approved, dismissed
            $table->timestamps();
        });

        Schema::create('task_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('proposal_id')->nullable();
            $table->string('status')->default('queued'); // queued, generating, ready, failed
            $table->longText('content')->nullable();
            $table->text('error')->nullable();
            $table->unsignedInteger('tokens')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });

        Schema::table('ai_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('proposal_id')->nullable()->after('task_id');
        });
    }

    public function down(): void
    {
        Schema::table('ai_messages', function (Blueprint $table) {
            $table->dropColumn('proposal_id');
        });

        Schema::dropIfExists('task_drafts');
        Schema::dropIfExists('ai_work_proposals');
    }
};
