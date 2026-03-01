<?php

namespace PageMill\HTTP\Tests\Helpers;

use PageMill\HTTP\Header\HeaderSender;

/**
 * Test header sender that stores headers in memory
 *
 * This implementation stores headers in an array for testing without
 * actually sending HTTP headers. Allows verification of what headers
 * would have been sent.
 */
class TestHeaderSender implements HeaderSender {

    /**
     * Sent headers storage
     *
     * @var array<string>
     */
    protected array $sent_headers = [];

    /**
     * Sends (stores) HTTP header
     *
     * @param string $header Header string in "Name: value" format
     *
     * @return void
     */
    public function send(string $header): void {
        $this->sent_headers[] = $header;
    }

    /**
     * Gets all sent headers
     *
     * @return array<string> Array of header strings
     */
    public function getSentHeaders(): array {
        return $this->sent_headers;
    }

    /**
     * Clears sent headers (useful between test methods)
     *
     * @return void
     */
    public function clear(): void {
        $this->sent_headers = [];
    }

    /**
     * Checks if specific header was sent
     *
     * @param string $needle Header to look for (case-sensitive)
     *
     * @return bool True if header was sent
     */
    public function hasSent(string $needle): bool {
        return in_array($needle, $this->sent_headers, true);
    }
}
