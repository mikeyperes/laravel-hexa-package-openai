<?php
// Check incomplete and split SSE frames without a network call.
namespace hexa_package_openai\Tests;

use hexa_package_openai\Api\EventStream;
use PHPUnit\Framework\TestCase;

/** Protect incremental delivery across network fragments. */
final class StreamFramesTest extends TestCase
{
    /** Keep safe provider codes while discarding sensitive upstream context. */
    public function test_provider_codes(): void
    {
        foreach ([[429,'credit_balance_exhausted','Insufficient quota','insufficient_quota'],
            [429,'rate_limit_exceeded','Too many requests','rate_limit'],
            [403,'permission-denied','Team reached its spending limit','billing_limit']] as [$status,$code,$message,$reason]) {
            $error = \hexa_package_openai\Api\ProviderError::response($status,json_encode(compact('code','message')));
            self::assertSame($code,$error->providerCode);
            self::assertSame($reason,$error->reason);
            self::assertSame('provider_http_'.$status,$error->getMessage());
        }
        $error = \hexa_package_openai\Api\ProviderError::response(401,'{"code":"sk-fake-sensitive-string","message":"private body"}');
        self::assertNull($error->providerCode);
        self::assertStringNotContainsString('private',$error->getMessage());
    }

    /** Split a JSON record and verify the terminal marker arrives separately. */
    public function test_split_frames(): void
    {
        $stream = new EventStream();
        $events = [];
        $read = static function ($event) use (&$events) {
            $events[] = $event;
        };
        $stream->feed("event: delta\r\ndata: {\"id\":", $read);
        self::assertSame([], $events);
        $stream->feed("42}\r\n\r\ndata: [DONE]\n\n", $read);
        self::assertSame([['id'=>42],['done'=>true]], $events);
    }
}
