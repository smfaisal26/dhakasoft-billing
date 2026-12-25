<?php

namespace App\Services\Sms\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sends one HTTP request per SMS, several at a time, so that each number gets its own true result.
 */
abstract class HttpGateway implements GatewayDriver
{
    protected const TIMEOUT = 20;

    /** @param array<string, mixed> $config */
    public function __construct(protected array $config) {}

    abstract protected function request(PendingRequest $http, string $phone, string $body, ?string $sender): mixed;

    abstract protected function interpret(Response $response): SendResult;

    public function send(array $messages, ?string $sender): array
    {
        $responses = Http::pool(function (Pool $pool) use ($messages, $sender) {
            foreach ($messages as $key => $message) {
                $this->request($pool->as((string) $key)->connectTimeout(8)->timeout(self::TIMEOUT), $message['phone'], $message['body'], $sender);
            }
        });

        $results = [];
        foreach ($messages as $key => $message) {
            $response = $responses[$key] ?? null;
            $results[$key] = $response instanceof Response ? $this->interpret($response) : $this->interpretFailure($response);
        }

        return $results;
    }

    private function interpretFailure(mixed $error): SendResult
    {
        $text = $error instanceof \Throwable ? $error->getMessage() : 'no response';

        // cURL 5, 6, 7 and 35: the request never reached the gateway, so nothing was sent.
        return preg_match('/cURL error (5|6|7|35):/', $text)
            ? SendResult::halt('গেটওয়েতে সংযোগ হচ্ছে না')
            : SendResult::unknown('গেটওয়ে সময়মতো উত্তর দেয়নি');
    }

    /** Short error text that never contains the account's secrets. */
    protected function clean(string $text): string
    {
        $secrets = array_filter([$this->config['api_key'] ?? null], fn ($s) => is_string($s) && $s !== '');

        return Str::limit(trim(strip_tags(str_replace($secrets, '***', $text))), 200);
    }
}
