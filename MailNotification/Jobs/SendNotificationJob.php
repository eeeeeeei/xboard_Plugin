<?php

namespace Plugin\MailNotification\Jobs;

use App\Services\MailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Plugin\MailNotification\Services\NotificationConfig;
use RuntimeException;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $tries = 4;
    public $timeout = 30;

    public function __construct(
        public string $event,
        public string $identity,
        public string $recipient,
        public string $subject,
        public string $body,
        public string $appName,
        public string $appUrl
    ) {
        $this->onQueue('send_email');
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(): void
    {
        if (NotificationConfig::forEvent($this->event) === null) {
            return;
        }
        $key = 'mail_notification:' . hash('sha256', $this->identity . ':' . strtolower($this->recipient));
        $lock = Cache::lock($key . ':lock', 75);
        if (!$lock->get()) {
            throw new RuntimeException('邮件通知正在发送，请稍后重试');
        }
        try {
            if (Cache::has($key . ':sent') || NotificationConfig::forEvent($this->event) === null) {
                return;
            }
            $result = MailService::sendEmail([
                'email' => $this->recipient,
                'subject' => $this->subject,
                'template_name' => 'notify',
                'template_value' => [
                    'name' => $this->appName,
                    'url' => $this->appUrl,
                    'content' => $this->body,
                    'content_mode' => 'text',
                ],
            ]);
            if (!empty($result['error'])) {
                throw new RuntimeException('邮件通知发送失败');
            }
            // SMTP 接收与缓存写入无法原子提交；崩溃窗口及标记过期后可能重复投递（至少一次语义）。
            Cache::put($key . ':sent', true, 30 * 86400);
        } finally {
            $lock->release();
        }
    }
}
