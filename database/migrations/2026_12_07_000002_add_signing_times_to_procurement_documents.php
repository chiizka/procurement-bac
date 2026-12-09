<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SIGNING_COLUMNS = [
        'rfqs' => ['bac_chairperson_signed_at'],
        'abstracts' => ['hope_signed_at'],
        'purchase_orders' => ['approver_signed_at', 'accountant_signed_at', 'supplier_signed_at'],
        'job_orders' => ['approver_signed_at', 'accountant_signed_at', 'supplier_signed_at'],
    ];

    public function up(): void
    {
        foreach (self::SIGNING_COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column) {
                    $blueprint->dateTime($column)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::SIGNING_COLUMNS as $table => $columns) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($columns));
        }
    }
};
