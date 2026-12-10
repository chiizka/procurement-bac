<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            // status the PR had before BAC clicked "Allow editing" (so Cancel can go back to it)
            $table->string('reopened_from')->nullable();
            // frozen copy of the PR taken when BAC clicked "Allow editing" (the "before" of the changes view)
            $table->json('review_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropColumn(['reopened_from', 'review_snapshot']);
        });
    }
};