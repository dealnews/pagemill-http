<?php

namespace PageMill\HTTP\Tests\Functional;

/**
 * HTTP response from functional test server
 *
 * Simple value object holding response data from test HTTP requests.
 */
class HttpResponse {

    /**
     * HTTP status code
     *
     * @var int
     */
    public int $status_code;

    /**
     * Response headers
     *
     * @var array<string,string>
     */
    public array $headers;

    /**
     * Response body
     *
     * @var string
     */
    public string $body;

    /**
     * Creates response object
     *
     * @param int                  $status_code HTTP status code
     * @param array<string,string> $headers     Response headers
     * @param string               $body        Response body
     */
    public function __construct(
        int $status_code,
        array $headers,
        string $body
    ) {
        $this->status_code = $status_code;
        $this->headers = $headers;
        $this->body = $body;
    }

    /**
     * Gets header value (case-insensitive)
     *
     * @param string $name Header name
     *
     * @return string|null Header value or null if not found
     */
    public function getHeader(string $name): ?string {
        $lower_name = strtolower($name);
        
        foreach ($this->headers as $header_name => $value) {
            if (strtolower($header_name) === $lower_name) {
                return $value;
            }
        }
        
        return null;
    }

    /**
     * Checks if header exists
     *
     * @param string $name Header name (case-insensitive)
     *
     * @return bool True if header exists
     */
    public function hasHeader(string $name): bool {
        return $this->getHeader($name) !== null;
    }

    /**
     * Decodes JSON body
     *
     * @return array<mixed>|null Decoded JSON or null if invalid
     */
    public function json(): ?array {
        $decoded = json_decode($this->body, true);
        return is_array($decoded) ? $decoded : null;
    }
}
