<?php

namespace Plugin\MailNotification\Services;

use App\Models\Plugin;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationConfig
{
    public static function forEvent(string $event): ?array
    {
        if (!in_array($event, ['ticket_created', 'ticket_admin_reply', 'order_completed'], true)) {
            return null;
        }
        $plugin = Plugin::query()->where('code', 'mail_notification')->first();
        if (!$plugin || !$plugin->is_enabled) {
            return null;
        }
        $schema = json_decode(file_get_contents(dirname(__DIR__) . '/config.json'), true, 512, JSON_THROW_ON_ERROR);
        $defaults = array_map(fn ($field) => $field['default'], $schema['config']);
        $stored = json_decode($plugin->config ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        $config = array_replace($defaults, $stored);
        return filter_var($config[$event . '_enabled'], FILTER_VALIDATE_BOOLEAN) ? $config : null;
    }

    public static function recipients(mixed $input): array
    {
        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : preg_split('/[,\r\n]+/', $input);
        }
        if (!is_array($input)) {
            self::warn('邮件通知收件人格式无效', 'configuration');
            return [];
        }
        $recipients = [];
        foreach ($input as $value) {
            if (!is_string($value)) {
                self::warn('邮件通知已跳过无效收件人', 'configuration');
                continue;
            }
            $address = trim($value);
            if ($address === '') {
                continue;
            }
            if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
                self::warn('邮件通知已跳过无效收件人', 'configuration');
                continue;
            }
            $recipients[strtolower($address)] = $address;
        }
        return array_values($recipients);
    }

    public static function render(string $template, array $values): string
    {
        $replacements = [];
        foreach ($values as $name => $value) {
            $replacements['{{' . $name . '}}'] = $value;
        }
        return strtr($template, $replacements);
    }

    public static function warn(string $message, string $event, ?Throwable $exception = null): void
    {
        try {
            Log::warning($message, ['event' => $event, 'exception' => $exception ? get_class($exception) : null]);
        } catch (Throwable) {
        }
    }
}
