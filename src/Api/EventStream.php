<?php
// Forward complete SSE data records while the pinned HTTP request is running.
namespace hexa_package_openai\Api;

use hexa_core\Security\Http\{OutboundHttpRequest, OutboundHttpResponse, OutboundUrlGuard, SafeOutboundHttpClient};
use RuntimeException;

/** Incrementally decode provider events using the Core validation and connection options. */
final class EventStream
{
    private string $pending = '';

    /** Keep partial frames across arbitrary TCP boundaries. */
    public function feed(string $bytes, callable $event): void
    {
        $this->pending .= $bytes;
        while (preg_match('/\r?\n\r?\n/', $this->pending, $m, PREG_OFFSET_CAPTURE)) {
            [$break, $offset] = $m[0];
            $frame = substr($this->pending, 0, $offset);
            $this->pending = substr($this->pending, $offset + strlen($break));
            preg_match_all('/^data: ?(.*)$/m', $frame, $lines);
            $data = trim(implode("\n", $lines[1]));
            if ($data !== '') {
                $event($data === '[DONE]' ? ['done' => true] : json_decode($data, true, 64, JSON_THROW_ON_ERROR));
            }
        }
    }

    /** Use Core's transport injection point so inbound data need not wait for the full body. */
    public function send(string $url, array $headers, array $payload, callable $event): void
    {
        $client = new SafeOutboundHttpClient(app(OutboundUrlGuard::class), function (OutboundHttpRequest $request) use ($event) {
            $handle = curl_init();
            // Summary: Distinguish account quota from a transient rate limit.
            // Issue: HTTP 429 alone did not explain why a live model call failed.
            // Solution: Keep a bounded error body private and return only a known error code.
            $errorBody = '';
            $bytes = 0;
            $options = $request->curlOptions();
            $options[CURLOPT_WRITEFUNCTION] = function ($handle, string $data) use ($event, &$bytes, $request, &$errorBody) {
                $bytes += strlen($data);
                if ($bytes > $request->maxResponseBytes) {
                    return 0;
                }
                if (curl_getinfo($handle, CURLINFO_RESPONSE_CODE) === 200) {
                    $this->feed($data, $event);
                } elseif (strlen($errorBody) < 8192) {
                    $errorBody .= substr($data,0,8192);
                }
                return strlen($data);
            };
            if (!curl_setopt_array($handle, $options) || !curl_exec($handle)) {
                throw new RuntimeException('stream_interrupted');
            }
            return new OutboundHttpResponse(curl_getinfo($handle, CURLINFO_RESPONSE_CODE), [], $errorBody, bodyBytes: $bytes);
        });
        $response = $client->request('POST', $url, [
            'headers' => $headers + ['Content-Type' => 'application/json','Accept' => 'text/event-stream'],
            'body' => json_encode($payload, JSON_THROW_ON_ERROR), 'max_redirects' => 0,
            'https_only' => true, 'timeout' => 60, 'max_bytes' => 4194304,
        ]);
        if (!$response->successful()) {
            $code = json_decode($response->body,true)['error']['code'] ?? '';
            $suffix = in_array($code,['insufficient_quota','rate_limit_exceeded','billing_hard_limit_reached'],true) ? '_'.$code : '';
            throw new RuntimeException('provider_http_'.$response->status.$suffix);
        }
    }
}
