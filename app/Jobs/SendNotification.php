<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use App\Services\MessageGateway;
use App\Services\Sms;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $logId) {}

    public function handle(MessageGateway $gateway, Sms $sms): void
    {
        $log = NotificationLog::withoutGlobalScopes()->find($this->logId);
        if (! $log || ! in_array($log->status, ['queued', 'failed'], true)) {
            return;
        }

        $result = $log->channel === 'sms' && $log->sms_vars && Sms::ready()
            ? $sms->send($log->sms_vars['t'] ?? $log->type, $log->recipient, $log->sms_vars['v'] ?? [])
            : $gateway->send($log->channel, $log->recipient, $log->message);

        // credits come back when the message did not go out
        if ($result['status'] !== 'sent' && $log->credits > 0) {
            Sms::refund($log->school_id, $log->credits);
            $result['credits'] = 0;
        }
        $log->update($result);
    }
}
