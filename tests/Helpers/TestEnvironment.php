<?php

namespace PageMill\HTTP\Tests\Helpers;

use PageMill\HTTP\Environment\ResponseEnvironment;

/**
 * Test environment using mock state
 *
 * This implementation stores state internally for testing without
 * touching PHP's global functions. Used in unit tests to verify
 * Response class behavior.
 */
class TestEnvironment implements ResponseEnvironment {

    /**
     * Mock INI settings
     *
     * @var array<string, string>
     */
    protected array $ini_settings = [];

    /**
     * Mock HTTP response code
     *
     * @var int
     */
    protected int $response_code = 200;

    /**
     * Mock headers sent flag
     *
     * @var bool
     */
    protected bool $headers_sent = false;

    /**
     * Mock output buffer handlers
     *
     * @var array<string>
     */
    protected array $output_handlers = [];

    /**
     * Mock $_SERVER array
     *
     * @var array<string, mixed>
     */
    protected array $server = [];

    /**
     * Flag tracking if terminateRequest() was called
     *
     * @var bool
     */
    protected bool $terminated = false;

    /**
     * Creates test environment with optional initial state
     *
     * @param array<string, string> $ini_settings Initial INI settings
     * @param array<string, mixed>  $server       Initial $_SERVER values
     */
    public function __construct(array $ini_settings = [], array $server = []) {
        $this->ini_settings = $ini_settings;
        $this->server = $server;
    }

    /**
     * Gets mock INI setting
     *
     * @param string $key Setting name
     *
     * @return string Current value or empty string if not set
     */
    public function getIni(string $key): string {
        return $this->ini_settings[$key] ?? '';
    }

    /**
     * Sets mock INI setting
     *
     * @param string $key   Setting name
     * @param string $value Value to set
     *
     * @return void
     */
    public function setIni(string $key, string $value): void {
        $this->ini_settings[$key] = $value;
    }

    /**
     * Gets mock response code
     *
     * @return int Current response code
     */
    public function getResponseCode(): int {
        return $this->response_code;
    }

    /**
     * Sets mock response code
     *
     * @param int $code Status code to set
     *
     * @return int Previous response code
     */
    public function setResponseCode(int $code): int {
        $previous = $this->response_code;
        $this->response_code = $code;
        return $previous;
    }

    /**
     * Gets mock headers sent flag
     *
     * @return bool True if headers marked as sent
     */
    public function headersSent(): bool {
        return $this->headers_sent;
    }

    /**
     * Sets mock headers sent flag (for testing error conditions)
     *
     * @param bool $sent Flag value
     *
     * @return void
     */
    public function setHeadersSent(bool $sent): void {
        $this->headers_sent = $sent;
    }

    /**
     * Gets mock output buffer handlers
     *
     * @return array<string> Handler names
     */
    public function getOutputHandlers(): array {
        return $this->output_handlers;
    }

    /**
     * Sets mock output handlers (for testing buffer draining)
     *
     * @param array<string> $handlers Handler names
     *
     * @return void
     */
    public function setOutputHandlers(array $handlers): void {
        $this->output_handlers = $handlers;
    }

    /**
     * Removes one mock output handler
     *
     * @return bool True if handler removed, false if no handlers
     */
    public function endCleanOutput(): bool {
        if (empty($this->output_handlers)) {
            return false;
        }
        array_pop($this->output_handlers);
        return true;
    }

    /**
     * Mock flush (no-op in tests)
     *
     * @return void
     */
    public function flush(): void {
        // No-op in tests
    }

    /**
     * Mock terminate - sets flag instead of exiting
     *
     * @return void
     */
    public function terminateRequest(): void {
        $this->terminated = true;
    }

    /**
     * Checks if terminate was called
     *
     * @return bool True if terminateRequest() was called
     */
    public function wasTerminated(): bool {
        return $this->terminated;
    }

    /**
     * Gets value from mock $_SERVER
     *
     * @param string $key Server variable name
     *
     * @return mixed Value or null if not set
     */
    public function getServerVar(string $key): mixed {
        return $this->server[$key] ?? null;
    }

    /**
     * Sets mock $_SERVER value (for testing)
     *
     * @param string $key   Server variable name
     * @param mixed  $value Value to set
     *
     * @return void
     */
    public function setServerVar(string $key, mixed $value): void {
        $this->server[$key] = $value;
    }
}
