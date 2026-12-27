<?php

namespace hexa_package_openai\Tests;

use Tests\TestCase;

/** The package loads only folders it has. */
final class LoadedFoldersTest extends TestCase
{
    /** Every folder of database changes the running application knows for this package exists. */
    public function test_no_missing_folder_is_loaded(): void
    {
        $package = (string) realpath(dirname(__DIR__));
        $mine = array_filter($this->app['migrator']->paths(), static fn (string $path): bool => str_contains($path, basename($package)));

        $this->assertSame([], array_values(array_filter($mine, static fn (string $path): bool => ! is_dir($path))));
    }
}
