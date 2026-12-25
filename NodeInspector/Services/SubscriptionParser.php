<?php

namespace Plugin\NodeInspector\Services;

final class SubscriptionParser
{
    public function parse(string $body): array
    {
        $body = trim($body);
        if ($body === '') {
            return ['nodes' => [], 'skipped' => 0];
        }

        $text = str_contains($body, '://') ? $body : $this->decode($body);
        if ($text === null || !mb_check_encoding($text, 'UTF-8') || (trim($text) !== '' && !str_contains($text, '://'))) {
            throw new \UnexpectedValueException('订阅没有返回通用节点链接。');
        }

        $nodes = [];
        $skipped = 0;
        foreach (preg_split('/\r\n|\r|\n/', $text, -1, PREG_SPLIT_NO_EMPTY) as $line) {
            $link = trim($line);
            if ($link === '') {
                continue;
            }
            $node = $this->parseLink($link);
            if ($node === null) {
                $skipped++;
            } elseif (!preg_match('/^(?:\[[a-z0-9]+\])?(?:剩余流量：|套餐到期：|距离下次重置剩余：|过滤掉\d+条线路$)/iu', $node['name'])) {
                $nodes[] = $node;
            }
        }
        return ['nodes' => $nodes, 'skipped' => $skipped];
    }

    public function parseLink(string $link): ?array
    {
        if (preg_match('/[\x00-\x20\x7f]/', $link) || !preg_match('~^(vmess|vless|ss|trojan|hysteria2?|hy2|tuic|anytls|socks5?|https?|mierus)://(.+)$~isD', $link, $matches)) {
            return null;
        }
        $scheme = strtolower($matches[1]);
        [$address, $fragment] = array_pad(explode('#', $matches[2], 2), 2, '');
        $name = rawurldecode($fragment);

        if ($scheme === 'vmess') {
            $config = json_decode($this->decode($address) ?? '', true);
            if (!is_array($config) || !is_string($config['add'] ?? null) || $config['add'] === ''
                || !is_string($config['id'] ?? null) || $config['id'] === '' || !$this->validPort($config['port'] ?? null)) {
                return null;
            }
            $name = is_string($config['ps'] ?? null) ? $config['ps'] : $name;
            return ['name' => $name ?: $config['add'], 'protocol' => $scheme, 'host' => $config['add'], 'port' => (int) $config['port'], 'config' => $config, 'link' => $link];
        }

        [$authority, $query] = array_pad(explode('?', $address, 2), 2, '');
        $authority = rtrim($authority, '/');
        if ($scheme === 'ss' && !str_contains($authority, '@')) {
            $authority = $this->decode($authority) ?? '';
        }
        $at = strrpos($authority, '@');
        $credentials = $at === false ? '' : substr($authority, 0, $at);
        $endpoint = $at === false ? $authority : substr($authority, $at + 1);
        if (!preg_match('/^(?:\[([a-f0-9:.]+)\]|([^:\s\/?#@\[\]]+))(?::(\d{1,5}))?$/iD', $endpoint, $parts)) {
            return null;
        }
        $host = $parts[1] !== '' ? $parts[1] : $parts[2];
        $params = [];
        foreach (explode('&', $query) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $params[urldecode($key)] = urldecode($value);
        }
        $port = $parts[3] ?? ($scheme === 'mierus' ? ($params['port'] ?? '') : '');
        if (!$this->validPort($port) && !($scheme === 'mierus' && is_string($port) && preg_match('/^(\d{1,5})-(\d{1,5})$/D', $port, $range) && $this->validPort($range[1]) && $this->validPort($range[2]) && (int) $range[1] <= (int) $range[2])) {
            return null;
        }

        $credentials = rawurldecode($credentials);
        $auth = match ($scheme) {
            'ss' => $this->splitCredentials($credentials, 'method', true),
            'vless' => ['uuid' => $credentials],
            'tuic' => $this->splitCredentials($credentials, 'uuid'),
            'socks', 'socks5', 'http', 'https' => $this->splitCredentials($credentials, 'username', true),
            'mierus' => $this->splitCredentials($credentials, 'username'),
            'hysteria' => ['auth' => $params['auth'] ?? $credentials],
            default => ['password' => $credentials],
        };
        if (($scheme === 'ss' && ($auth['method'] === '' || $auth['password'] === ''))
            || ($scheme === 'hysteria' ? $auth['auth'] === '' : $credentials === '')) {
            return null;
        }
        $port = ctype_digit((string) $port) ? (int) $port : $port;
        $config = ['server' => $host, 'port' => $port] + $auth;
        if ($params !== []) {
            $config['parameters'] = $params;
        }
        $name = $name ?: ($scheme === 'mierus' ? ($params['profile'] ?? '') : '');
        return ['name' => $name ?: $host, 'protocol' => $scheme, 'host' => $host, 'port' => $port, 'config' => $config, 'link' => $link];
    }

    private function splitCredentials(string $credentials, string $key, bool $encoded = false): array
    {
        if ($encoded && !str_contains($credentials, ':')) {
            $credentials = $this->decode($credentials) ?? $credentials;
        }
        [$first, $password] = array_pad(explode(':', $credentials, 2), 2, '');
        return [$key => $first, 'password' => $password];
    }

    private function validPort(mixed $port): bool
    {
        return (is_int($port) || is_string($port)) && ctype_digit((string) $port) && (int) $port >= 1 && (int) $port <= 65535;
    }

    private function decode(string $value): ?string
    {
        $result = base64_decode(strtr($value, '-_', '+/'), true);
        return $result === false ? null : $result;
    }
}
