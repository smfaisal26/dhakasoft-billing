<?php

namespace App\Services\Sms\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * Any provider with a plain HTTP API, described by the admin: address, method, fields and the text that
 * marks a successful answer.
 */
class CustomGateway extends HttpGateway
{
    protected function request(PendingRequest $http, string $phone, string $body, ?string $sender): mixed
    {
        $values = [
            '{api_key}' => (string) ($this->config['api_key'] ?? ''),
            '{to}' => $phone,
            '{to_local}' => substr($phone, 2),
            '{message}' => $body,
            '{sender}' => (string) $sender,
        ];
        $fields = array_map(fn (string $v) => strtr($v, $values), self::parseLines((string) ($this->config['params'] ?? '')));
        $http = $http->withHeaders(array_map(fn (string $v) => strtr($v, $values), self::parseLines((string) ($this->config['headers'] ?? ''))));
        $url = (string) ($this->config['url'] ?? '');

        return match ($this->config['method'] ?? 'POST') {
            'GET' => $http->get($url, $fields),
            'JSON' => $http->asJson()->post($url, $fields),
            default => $http->asForm()->post($url, $fields),
        };
    }

    protected function interpret(Response $response): SendResult
    {
        // Spaces are ignored so that the way the provider formats its JSON does not matter.
        $body = $response->body();
        $compact = preg_replace('/\s+/', '', $body);
        $needle = preg_replace('/\s+/', '', (string) ($this->config['success_text'] ?? ''));
        if ($response->successful() && $needle !== '' && mb_stripos($compact, $needle) !== false) {
            return SendResult::sent();
        }
        $error = $this->clean('HTTP '.$response->status().': '.$body);
        if (in_array($response->status(), [401, 402, 403], true)) {
            return SendResult::halt($error);
        }

        return $response->serverError() ? SendResult::unknown($error) : SendResult::failed($error);
    }

    public function balance(): ?string
    {
        return null;
    }

    /**
     * Read "name=value" lines.
     *
     * @return array<string, string>
     */
    public static function parseLines(string $text): array
    {
        $fields = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            if (str_contains($line, '=')) {
                [$name, $value] = explode('=', $line, 2);
                if (trim($name) !== '') {
                    $fields[trim($name)] = trim($value);
                }
            }
        }

        return $fields;
    }
}
