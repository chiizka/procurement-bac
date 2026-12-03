<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            // No foreign key on purpose: group PRs are force-deleted on ungroup
            // and PRs are soft-deleted, but their logs must survive.
            $table->unsignedBigInteger('purchase_request_id')->nullable()->index()->after('subject_label');
        });

        // Backfill existing log rows
        $rfqPr = DB::table('rfqs')->pluck('purchase_request_id', 'id');
        $twgPr = DB::table('twg_reports')->pluck('rfq_id', 'id')->map(fn ($r) => $rfqPr[$r] ?? null);
        $absPr = DB::table('abstracts')->pluck('twg_report_id', 'id')->map(fn ($t) => $twgPr[$t] ?? null);

        DB::table('activity_logs')->whereNotNull('subject_type')->orderBy('id')->each(function ($log) use ($rfqPr, $twgPr, $absPr) {
            $prId = match ($log->subject_type) {
                \App\Models\PurchaseRequest::class => $log->subject_id,
                \App\Models\Rfq::class => $rfqPr[$log->subject_id] ?? null,
                \App\Models\TwgReport::class => $twgPr[$log->subject_id] ?? null,
                \App\Models\AbstractOfQuotation::class => $absPr[$log->subject_id] ?? null,
                default => null,
            };
            if ($prId) {
                DB::table('activity_logs')->where('id', $log->id)->update(['purchase_request_id' => $prId]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropColumn('purchase_request_id');
        });
    }
};