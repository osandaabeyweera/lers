<?php
declare(strict_types=1);

namespace Tests\Integration;

use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;
use Tests\Support\LersTestCase;

/** Every integration test starts with a fresh lers_test database and a running app. */
abstract class IntegrationTestCase extends LersTestCase
{
    protected function setUp(): void
    {
        TestApp::resetDatabase();
        TestApp::startServer();
    }

    protected function browser(): HttpClient
    {
        return new HttpClient();
    }

    /** "2026-12-15" for tomorrow, so bookings are always in the future. */
    protected static function day(int $offset): string
    {
        return date('Y-m-d', strtotime("+$offset day"));
    }
}
