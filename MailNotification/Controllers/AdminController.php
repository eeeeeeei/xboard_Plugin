<?php

namespace Plugin\MailNotification\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Plugin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Plugin\MailNotification\Services\NotificationConfig;

class AdminController extends Controller
{
    private const EVENTS = ['ticket_created', 'ticket_admin_reply', 'order_completed'];

    public function edit()
    {
        return view('MailNotification::admin');
    }

    public function show()
    {
        $plugin = Plugin::query()->where('code', 'mail_notification')->firstOrFail();
        $schema = json_decode(file_get_contents(dirname(__DIR__) . '/config.json'), true, 512, JSON_THROW_ON_ERROR);
        $defaults = array_map(fn ($field) => $field['default'], $schema['config']);
        $stored = json_decode($plugin->config ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        $config = array_intersect_key(array_replace($defaults, $stored), $defaults);
        $config['recipients'] = NotificationConfig::recipients($config['recipients']);
        foreach (self::EVENTS as $event) {
            $config[$event . '_enabled'] = filter_var($config[$event . '_enabled'], FILTER_VALIDATE_BOOLEAN);
        }
        return response()->json(['data' => $config])->header('Cache-Control', 'no-store');
    }

    public function update(Request $request)
    {
        $fields = ['recipients' => ['present', 'array', 'max:100']];
        foreach (self::EVENTS as $event) {
            $fields[$event . '_enabled'] = ['required', 'boolean'];
            $fields[$event . '_subject'] = ['required', 'string', 'max:255', 'not_regex:/[\r\n\x00]/'];
            $fields[$event . '_body'] = ['required', 'string', 'max:20000'];
        }
        $validator = Validator::make($request->all(), $fields);
        $validator->after(function ($validator) use ($request) {
            $recipients = $request->input('recipients', []);
            if (!is_array($recipients)) {
                return;
            }
            foreach ($recipients as $index => $recipient) {
                if (!is_string($recipient) || strlen($recipient) > 254 || !filter_var(trim($recipient), FILTER_VALIDATE_EMAIL)) {
                    $validator->errors()->add("recipients.$index", '请输入有效的收件人邮箱。');
                }
            }
        });
        $validated = $validator->validate();
        $validated['recipients'] = NotificationConfig::recipients($validated['recipients']);
        $plugin = Plugin::query()->where('code', 'mail_notification')->firstOrFail();
        $existing = json_decode($plugin->config ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        $plugin->config = json_encode(array_replace($existing, $validated), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $plugin->save();
        return response()->json(['message' => '配置已保存']);
    }
}
