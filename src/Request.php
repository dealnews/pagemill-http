<?php

namespace PageMill\HTTP;

use PageMill\HTTP\Traits\Singleton;

/**
 * HTTP Request handler
 *
 * Handles incoming HTTP request data including headers and provides
 * case-insensitive header access per HTTP RFC specifications.
 */
class Request extends HTTP {

    use Singleton;

    /**
     * Server variables array
     *
     * @var array<string, mixed>
     */
    protected array $server;

    /**
     * Creates a new Request instance
     *
     * @param array<string, mixed>|null $server Optional server array for testing.
     *                                           Defaults to $_SERVER
     */
    public function __construct(?array $server = null) {
        $this->server = $server ?? $_SERVER;
    }

    /**
     * Cached parsed headers for this instance
     *
     * @var array<string, string>|null
     */
    protected ?array $headers = null;

    /**
     * Cached lowercase header lookups for this instance
     *
     * @var array<string, string>
     */
    protected array $lowerHeaders = [];

    /**
     * Gets the request headers
     *
     * Retrieves headers from apache_request_headers() if available,
     * otherwise falls back to parsing $_SERVER environment.
     *
     * @return array<string, string> Associative array of header names to values
     */
    public function headers(): array {
        if (is_null($this->headers)) {
            if (function_exists("apache_request_headers")) {
                $this->headers = apache_request_headers();
            } else {
                $this->headers = $this->headersFromEnv();
            }
        }
        return $this->headers;
    }

    /**
     * Gets the request headers from the $_SERVER array
     *
     * This primarily exists so it can be unit tested. Request::headers()
     * should always be called to get the request headers in production code.
     *
     * Converts HTTP_* keys from $_SERVER into proper Header-Case format
     * and includes CONTENT_TYPE and CONTENT_LENGTH directly.
     *
     * @return array<string, string> Associative array of header names to values
     */
    public function headersFromEnv(): array {
        $headers = array();
        // These may be passed along without the HTTP_ prefix
        $direct_values = [
            'CONTENT_TYPE',
            'CONTENT_LENGTH'
        ];
        foreach ($this->server as $key => $val) {
            $header_key = null;
            // convert the HTTP_FOO_BAR keys into Foo-Bar
            if (preg_match("/^HTTP_(.+)$/", $key, $matches)) {
                $header_key = $matches[1];
            } elseif (in_array($key, $direct_values)) {
                $header_key = $key;
            }
            if (!empty($header_key)) {
                $header_key = ucfirst(
                    preg_replace_callback(
                        "/_(\w)/",
                        function($matches) {
                            return "-".strtoupper($matches[1]);
                        },
                        strtolower($header_key)
                    )
                );
                $headers[$header_key] = $val;
            }
        }
        return $headers;
    }

    /**
     * Returns a request header value by name (case-insensitive)
     *
     * Per HTTP RFC, header names are case-insensitive. This method
     * normalizes lookup by converting all keys to lowercase internally.
     *
     * @param string $header Header name (case-insensitive)
     *
     * @return string|null Header value if found, null otherwise
     */
    public function header(string $header): ?string {
        if (empty($this->lowerHeaders)) {
            $headers = $this->headers();
            foreach ($headers as $request_header => $value) {
                $this->lowerHeaders[strtolower($request_header)] = $value;
            }
        }

        $low_header = strtolower($header);
        $value = null;
        if (isset($this->lowerHeaders[$low_header])) {
            $value = $this->lowerHeaders[$low_header];
        }

        return $value;
    }
}
