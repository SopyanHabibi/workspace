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
        Schema::table('task_drafts', function (Blueprint $table) {
            $table->string('format')->default('markdown')->after('content'); // markdown | html
        });
    }

    public function down(): void
    {
        Schema::table('task_drafts', function (Blueprint $table) {
            $table->dropColumn('format');
        });
    }
};
