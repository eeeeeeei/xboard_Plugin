<?php

namespace Plugin\NodeInspector\Controllers;

use App\Http\Controllers\PluginController;
use App\Http\Controllers\V1\Client\ClientController;
use App\Services\UserService;
use App\Utils\Helper;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Exception\WriterException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Plugin\NodeInspector\Services\SubscriptionParser;

final class NodeController extends PluginController
{
    private const NO_STORE = [
        'Cache-Control' => 'private, no-store',
        'Referrer-Policy' => 'no-referrer',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function page(): Response
    {
        $this->ensureEnabled();
        $nonce = base64_encode(random_bytes(18));

        return response()->view('NodeInspector::index', compact('nonce'), 200, self::NO_STORE + [
            'Content-Security-Policy' => "default-src 'none'; script-src 'nonce-{$nonce}'; style-src 'nonce-{$nonce}'; connect-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
        ]);
    }

    public function nodes(Request $request, ClientController $client, SubscriptionParser $parser): JsonResponse
    {
        $this->ensureEnabled();
        $user = $request->user('sanctum');
        $token = Helper::validateSubscriptionToken($user->token);
        if ($token === null) {
            return $this->json(['message' => '当前账号的订阅不可用。'], 403);
        }

        // 在应用内调用原生订阅逻辑，固定通用格式，不访问订阅域名或用户提供的 URL。
        try {
            $path = route('client.subscribe', ['token' => $token], false);
            $subscription = Request::create($path, 'GET', ['flag' => 'general']);
            $subscription->setUserResolver(fn () => $user);
            $result = $client->subscribe($subscription);
            if ($result->getStatusCode() === 403) {
                return $this->json(['message' => '当前账号的订阅不可用。'], 403);
            }
            if (!$result->isSuccessful() || !str_starts_with((string) $result->headers->get('Content-Type'), 'text/plain')) {
                return $this->json(['message' => '面板未返回通用订阅。'], 502);
            }

            return $this->json($parser->parse($result->getContent()));
        } catch (\Exception) {
            return $this->json(['message' => '暂时无法生成或解析通用订阅。'], 502);
        }
    }

    public function qr(Request $request, SubscriptionParser $parser, UserService $users): JsonResponse
    {
        $this->ensureEnabled();
        if (!$users->isAvailable($request->user('sanctum'))) {
            return $this->json(['message' => '当前账号的订阅不可用。'], 403);
        }

        $link = $request->input('link');
        if (!is_string($link) || strlen($link) > 2952 || !mb_check_encoding($link, 'UTF-8') || $parser->parseLink($link) === null) {
            return $this->json(['message' => '链接无效或过长，请复制链接手动导入。'], 422);
        }

        try {
            $matrix = Encoder::encode($link, ErrorCorrectionLevel::L(), 'UTF-8')->getMatrix();
        } catch (WriterException) {
            return $this->json(['message' => '链接过长，无法生成二维码，请复制链接手动导入。'], 422);
        }

        $rows = [];
        for ($y = 0; $y < $matrix->getHeight(); $y++) {
            $row = '';
            for ($x = 0; $x < $matrix->getWidth(); $x++) {
                $row .= $matrix->get($x, $y) === 1 ? '1' : '0';
            }
            $rows[] = $row;
        }

        return $this->json(['rows' => $rows]);
    }

    private function ensureEnabled(): void
    {
        abort_unless($this->isPluginEnabled(), 404, '', self::NO_STORE);
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, self::NO_STORE, JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
