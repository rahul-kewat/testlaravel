<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function testIfAssertionOkay(): void
    {
        $json = '{
            "target_id": "target_123",
            "command_id": "command_456",
            "sequence": 1,
            "type": "CREATE",
            "issued_at": "2024-06-01T12:00:00Z",
            "payload": {"key": "value"},
            "trace_id": "trace_789",
            "request_hash": "hash_abc",
            "previous_hash": "hash_def",
            "hash": "hash_ghi"
        }';
        $response = $this->post('POST', '/dispatch/commands', json_decode($json, true));
        $response->assertStatus(200);
        $response->assertJson(['created' => true]);

    }
}
