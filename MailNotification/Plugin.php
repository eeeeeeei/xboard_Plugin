<?php

namespace Plugin\MailNotification;

use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\Plugin\AbstractPlugin;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Plugin\MailNotification\Jobs\SendNotificationJob;
use Plugin\MailNotification\Services\NotificationConfig;
use Throwable;

class Plugin extends AbstractPlugin
{
    public function boot(): void
    {
        $this->listen('ticket.create.after', function ($ticket) {
            $this->notify('ticket_created', $ticket);
        });
        $this->listen('ticket.reply.admin.after', function ($payload) {
            $this->notify('ticket_admin_reply', $payload);
        });
        $this->listen('order.open.after', function ($order) {
            $this->notify('order_completed', $order);
        });
    }

    private function notify(string $event, mixed $payload): void
    {
        try {
            $config = NotificationConfig::forEvent($event);
            if ($config === null) {
                return;
            }
            $recipients = NotificationConfig::recipients($config['recipients']);
            if ($recipients === []) {
                return;
            }

            $message = null;
            $model = $payload;
            if ($event === 'ticket_admin_reply') {
                [$model, $message] = $payload;
                if (!$message instanceof TicketMessage || !$message->getKey()) {
                    return;
                }
            }
            if (($event === 'order_completed' && !$model instanceof Order)
                || ($event !== 'order_completed' && !$model instanceof Ticket)
                || !$model->getKey()) {
                return;
            }

            if ($event === 'order_completed' && (int) $model->total_amount === 0) {
                return;
            }

            $identity = $event . ':' . ($message ? $message->getKey() : $model->getKey());
            $user = User::find($model->user_id);
            $values = [
                'ticket_id' => $model instanceof Ticket ? (string) $model->id : '',
                'ticket_subject' => $model instanceof Ticket ? (string) $model->subject : '',
                'reply_content' => $message ? (string) $message->message : '',
                'user_id' => (string) $model->user_id,
                'user_email' => (string) ($user?->email ?? ''),
                'order_id' => $model instanceof Order ? (string) $model->id : '',
                'order_no' => $model instanceof Order ? (string) $model->trade_no : '',
                'order_amount' => $model instanceof Order ? number_format($model->total_amount / 100, 2, '.', '') : '',
                'app_name' => (string) admin_setting('app_name', 'XBoard'),
                'app_url' => (string) admin_setting('app_url', config('app.url')),
                'event_time' => now()->format('Y-m-d H:i:s'),
            ];
            $subject = preg_replace('/[\r\n\x00]+/', ' ', NotificationConfig::render($config[$event . '_subject'], $values));
            $body = NotificationConfig::render($config[$event . '_body'], $values);
            $model->getConnection()->afterCommit(function () use ($event, $identity, $recipients, $subject, $body, $values) {
                foreach ($recipients as $recipient) {
                    try {
                        Bus::dispatch(new SendNotificationJob($event, $identity, $recipient, $subject, $body, $values['app_name'], $values['app_url']));
                    } catch (Throwable $exception) {
                        NotificationConfig::warn('邮件通知入队失败', $event, $exception);
                    }
                }
            });
        } catch (Throwable $exception) {
            NotificationConfig::warn('邮件通知钩子失败', $event, $exception);
        }
    }
}
