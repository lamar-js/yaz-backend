<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The web app always says which language it wants (Arabic unless English is picked). Without this,
        // test requests would carry Symfony's default "en-us" like a browser set to English.
        $this->withHeader('Accept-Language', 'ar');
    }
}
