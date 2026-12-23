<?php
// Check incomplete and split SSE frames without a network call.
namespace hexa_package_openai\Tests;

use hexa_package_openai\Api\EventStream;
use PHPUnit\Framework\TestCase;

/** Protect incremental delivery across network fragments. */
final class StreamFramesTest extends TestCase
{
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
