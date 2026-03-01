<?php

namespace PageMill\HTTP\Environment;

/**
 * Production environment using real PHP functions
 *
 * This implementation uses actual PHP global functions for production use.
 * It's the default environment used by Response class in normal operation.
 */
class ProductionEnvironment implements ResponseEnvironment {

    /**
     * Gets a PHP ini setting value using ini_get()
     *
     * @param string $key INI setting name
     *
     * @return string Current value
     */
    public function getIni(string $key): string {
        return (string)ini_get($key);
    }

    /**
     * Sets a PHP ini setting using ini_set()
     *
     * @param string $key   INI setting name
     * @param string $value Value to set
     *
     * @return void
     */
    public function setIni(string $key, string $value): void {
        ini_set($key, $value);
    }

    /**
     * Gets current HTTP response code
     *
     * @return int Current response code
     */
    public function getResponseCode(): int {
        return http_response_code();
    }

    /**
     * Sets HTTP response code
     *
     * @param int $code Status code to set
     *
     * @return int Previous response code
     */
    public function setResponseCode(int $code): int {
        return http_response_code($code);
    }

    /**
     * Checks if headers have been sent
     *
     * @return bool True if headers sent
     */
    public function headersSent(): bool {
        return headers_sent();
    }

    /**
     * Gets active output buffer handlers
     *
     * @return array<string> Handler names
     */
    public function getOutputHandlers(): array {
        return ob_list_handlers();
    }

    /**
     * Cleans and ends output buffer
     *
     * @return bool Success status
     */
    public function endCleanOutput(): bool {
        return ob_end_clean();
    }

    /**
     * Flushes output buffers
     *
     * @return void
     */
    public function flush(): void {
        flush();
    }

    /**
     * Terminates request with exit()
     *
     * @return void Never returns
     */
    public function terminateRequest(): void {
        exit();
    }

    /**
     * Gets value from $_SERVER
     *
     * @param string $key Server variable name
     *
     * @return mixed Value or null if not set
     */
    public function getServerVar(string $key): mixed {
        return $_SERVER[$key] ?? null;
    }
}
