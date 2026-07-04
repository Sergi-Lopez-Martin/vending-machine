<?php

declare(strict_types=1);

it('allows the frontend dev server origin on preflight requests', function (): void {
    $this->call('OPTIONS', '/api/machine', server: [
        'HTTP_ORIGIN' => 'http://localhost:3000',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ])
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
});

it('never echoes a foreign origin back', function (): void {
    // With a single allowed origin the header always advertises that origin;
    // browsers on any other origin fail the CORS check precisely because the
    // header does not echo their origin back.
    $this->call('OPTIONS', '/api/machine', server: [
        'HTTP_ORIGIN' => 'http://evil.example',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ])
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
});
