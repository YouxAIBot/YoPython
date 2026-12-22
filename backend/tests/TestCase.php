<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Test tidak bergantung pada internet: semua domain dianggap bisa menerima email.
        \App\Rules\ReceivesEmail::$resolver = fn () => [['target' => 'mx.contoh']];
    }
}
