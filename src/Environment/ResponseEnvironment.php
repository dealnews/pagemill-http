<?php

namespace PageMill\HTTP\Environment;

/**
 * Response environment abstraction for testability
 *
 * Abstracts PHP global functions (ini_*, http_response_code, headers_sent, etc.)
 * to allow testing Response class without touching global state.
 *
 * Implementations:
 * - ProductionEnvironment: Uses real PHP functions for production
 * - TestEnvironment: Uses mock state for unit testing
 */
interface ResponseEnvironment {

    /**
     * Gets a PHP ini setting value
     *
     * @param string $key INI setting name (e.g., "default_mimetype")
     *
     * @return string Current value of the setting
     */
    public function getIni(string $key): string;

    /**
     * Sets a PHP ini setting value
     *
     * @param string $key   INI setting name
     * @param string $value Value to set
     *
     * @return void
     */
    public function setIni(string $key, string $value): void;

    /**
     * Gets the current HTTP response code
     *
     * @return int Current response code (e.g., 200, 404, 500)
     */
    public function getResponseCode(): int;

    /**
     * Sets the HTTP response code
     *
     * @param int $code HTTP status code to set
     *
     * @return int Previous response code
     */
    public function setResponseCode(int $code): int;

    /**
     * Checks if HTTP headers have already been sent
     *
     * @return bool True if headers sent, false otherwise
     */
    public function headersSent(): bool;

    /**
     * Gets list of active output buffering handlers
     *
     * @return array<string> List of handler names
     */
    public function getOutputHandlers(): array;

    /**
     * Cleans and ends the topmost output buffer
     *
     * @return bool True on success, false if no buffer to end
     */
    public function endCleanOutput(): bool;

    /**
     * Flushes system output buffers
     *
     * @return void
     */
    public function flush(): void;

    /**
     * Terminates the request (like exit())
     *
     * In production, calls exit(). In tests, throws exception or sets flag.
     *
     * @return void This method should not return in production
     */
    public function terminateRequest(): void;

    /**
     * Gets a value from the $_SERVER superglobal
     *
     * @param string $key Server variable name (e.g., "REQUEST_URI")
     *
     * @return mixed Value from $_SERVER or null if not set
     */
    public function getServerVar(string $key): mixed;
}
