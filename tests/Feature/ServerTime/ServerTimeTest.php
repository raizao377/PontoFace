<?php

namespace Tests\Feature\ServerTime;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class ServerTimeTest extends TestCase
{
    public function test_returns_the_server_clock_in_utc_format(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 18:30:45', 'UTC'));

        $response = $this->getJson('/api/server-time');

        $response
            ->assertOk()
            ->assertJson([
                'timezone' => 'UTC',
                'iso8601' => '2026-12-10T18:30:45Z',
                'timestamp' => 1796927445,
            ]);

        Carbon::setTestNow();
    }
}
