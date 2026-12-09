<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dateTime('requested_by_signed_at')->nullable();
            $table->dateTime('certified_funds_available_signed_at')->nullable();
            $table->dateTime('approved_by_signed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropColumn([
                'requested_by_signed_at',
                'certified_funds_available_signed_at',
                'approved_by_signed_at',
            ]);
        });
    }
};
