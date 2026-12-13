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
    Schema::create('work_items', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->string('title');
        $table->text('brief')->nullable();
        $table->date('deadline')->nullable();
        $table->string('status')->default('draft'); // draft, planned, converted
        $table->json('plan')->nullable();
        $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
        $table->timestamps();
    });

    Schema::create('workflow_stages', function (Blueprint $table) {
        $table->id();
        $table->foreignId('project_id')->constrained()->cascadeOnDelete();
        $table->string('name');
        $table->unsignedSmallInteger('position')->default(0);
        $table->timestamps();
    });

    Schema::create('task_dependencies', function (Blueprint $table) {
        $table->id();
        $table->foreignId('task_id')->constrained()->cascadeOnDelete();
        $table->foreignId('depends_on_task_id')->constrained('tasks')->cascadeOnDelete();
        $table->timestamps();

        $table->unique(['task_id', 'depends_on_task_id']);
    });

    Schema::table('tasks', function (Blueprint $table) {
        $table->unsignedBigInteger('stage_id')->nullable()->after('project_id')->index();
    });
}

public function down(): void
{
    Schema::table('tasks', function (Blueprint $table) {
        $table->dropColumn('stage_id');
    });

    Schema::dropIfExists('task_dependencies');
    Schema::dropIfExists('workflow_stages');
    Schema::dropIfExists('work_items');
}
};
