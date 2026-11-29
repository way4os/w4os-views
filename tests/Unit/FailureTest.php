<?php

use W4OS\Engine\Client\EngineException;
use W4OS\Views\Failure;

describe('a failure', function () {
    test('says its status code and its standard reason phrase, never translated, then what was asked', function () {
        expect(Failure::line(Failure::status(500), 'helpers: search'))->toBe('500 Internal Server Error · helpers: search')
            ->and(Failure::status(401))->toBe('401 Unauthorized')
            ->and(Failure::status(502))->toBe('502 Bad Gateway')
            ->and(Failure::status(599))->toBe('599')
            ->and(Failure::line('503 Service Unavailable', ''))->toBe('503 Service Unavailable');
    });

    test('without an HTTP answer, the short reason of the transport', function () {
        expect(Failure::transport('Failed to connect to 127.0.0.1 port 20290 after 0 ms: Could not connect to server'))->toBe('Connection refused')
            ->and(Failure::transport('Operation timed out after 30001 milliseconds'))->toBe('Timeout')
            ->and(Failure::transport('Idle timeout reached'))->toBe('Timeout')
            ->and(Failure::transport('Could not resolve host: grid.example.org'))->toBe('Could not resolve host')
            ->and(Failure::transport('something else'))->toBe('No answer');
    });
});
