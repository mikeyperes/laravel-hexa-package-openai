<?php

namespace hexa_package_openai\Services;

use hexa_core\Models\Setting;
use hexa_core\Services\CredentialService;

/** The one place the OpenAI key is read and saved, so every page and every call uses the same key. */
final class ApiKey
{
    /** Takes Core's store of encrypted keys. */
    public function __construct(private readonly CredentialService $credentials) {}

    /**
     * Gives the key, or an empty text when none is saved.
     *
     * Summary: looks in the encrypted store first, then where older versions saved it.
     * Issue: chat, recordings and the settings page each looked in a different place, so the page said "Not set" and
     * recordings failed while chat worked with the key saved by the older ChatGPT package (seen 2027-01-01).
     * Solution: one reader for all of them. The older places stay readable, so no site has to type its key again.
     * Test: ApiKeyTest.
     */
    public function get(): string
    {
        foreach ([
            fn (): ?string => $this->credentials->get('openai', 'api_key'),
            static fn (): mixed => Setting::getValue('openai_api_key'),
            fn (): ?string => $this->credentials->get('chatgpt', 'api_key'),
        ] as $place) {
            $key = $place();
            if (is_string($key) && trim($key) !== '') {
                return trim($key);
            }
        }

        return '';
    }

    /** Tells whether a key is saved, without calling OpenAI. */
    public function exists(): bool
    {
        return $this->get() !== '';
    }

    /**
     * Saves the key encrypted, in the place it is read from.
     *
     * Summary: replaces the key where it already is; a first key goes in this package's own place.
     * Issue: Code's terminals keep using the older ChatGPT place, so a key replaced on this page under a new name would
     * have left the terminals on the old key (found 2027-01-01, before it happened to anyone).
     * Solution: one saved key at a time. Moving the terminals' key instead would change how live terminals sign in.
     * Test: ApiKeyTest::test_a_replaced_key_stays_in_the_place_it_is_read_from.
     */
    public function save(string $key): void
    {
        $own = trim((string) $this->credentials->get('openai', 'api_key'));
        $setting = trim((string) Setting::getValue('openai_api_key'));
        $older = trim((string) $this->credentials->get('chatgpt', 'api_key'));
        $place = $own === '' && $setting === '' && $older !== '' ? 'chatgpt' : 'openai';

        $this->credentials->store($place, 'api_key', trim($key));
    }

    /** Gives the key for display: a fixed row of stars and the last four characters. */
    public function masked(): string
    {
        return self::mask($this->get());
    }

    /** Hides a key except its last four characters; the stars never tell its length. */
    public static function mask(string $key): string
    {
        return $key === '' ? '' : '************'.substr($key, -4);
    }
}
