<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        /** @phpstan-ignore-next-line */
        static::created(fn ($m) => $m->writeLog('created'));

        static::updated(function ($m) {
            $changes = collect($m->getChanges())
                ->except(['updated_at', 'updated_by', 'total_amount', 'content_changed_at'])
                ->map(fn ($new, $key) => [$m->getRawOriginal($key), $new])
                ->all();

            if ($changes) {
                $m->writeLog('updated', $changes);
            }
        });

        static::deleted(fn ($m) => $m->writeLog('deleted'));
    }

    protected function writeLog(string $action, ?array $changes = null): void
    {
        try {
            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'subject_type' => static::class,
                'subject_id' => $this->getKey(),
                'subject_label' => $this->logLabel(),
                'purchase_request_id' => $this->logPurchaseRequestId(),
                'changes' => $changes,
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function logPurchaseRequestId(): ?int
    {
        return null;
    }

    abstract public function logLabel(): string;
}
