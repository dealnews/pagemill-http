<?php

namespace PageMill\HTTP\Response;

use PageMill\HTTP\Traits\Singleton;
use PageMill\HTTP\Header\HeaderSender;
use PageMill\HTTP\Header\PhpHeaderSender;

/**
 * Response headers manager
 *
 * Manages HTTP response headers with validation and deferred sending.
 *
 * Why not just use header()? The header() function sends headers immediately,
 * preventing later modification. This class queues headers and sends them via
 * callback when PHP is ready, allowing inspection and manipulation before
 * they hit the wire.
 *
 * Usage:
 * ```php
 * $headers = Headers::init();
 * $headers->set("Content-Type", "application/json");
 * $headers->add("X-Custom", "value1");
 * $headers->add("X-Custom", "value2");
 * ```
 */
class Headers {

    use Singleton;

    /**
     * Headers queued for sending
     *
     * Structure: ['Header-Name' => ['value1', 'value2'], ...]
     *
     * @var array<string, array<string>>
     */
    protected array $headers = [];

    /**
     * Headers that cannot be managed by this class
     *
     * Set-Cookie requires special handling via setcookie() function.
     *
     * @var array<string>
     */
    protected array $disallowed_headers = [
        "Set-Cookie"
    ];

    /**
     * Header sender for outputting headers
     *
     * @var HeaderSender
     */
    protected HeaderSender $sender;

    /**
     * Creates a new Headers manager
     *
     * Registers a callback to send headers when PHP is ready. For testing,
     * pass null callback to skip registration, or custom sender for testing.
     *
     * @param callable|null     $callback Function to register the send callback.
     *                                    Defaults to Header\Callback::register
     * @param HeaderSender|null $sender   Header sender implementation.
     *                                    Defaults to PhpHeaderSender
     */
    public function __construct(?callable $callback = null, ?HeaderSender $sender = null) {
        if ($callback === null) {
            $callback = ["\PageMill\HTTP\Response\Header\Callback", "register"];
        }
        if (is_callable($callback)) {
            $callback([$this, "sendCallback"]);
        }

        $this->sender = $sender ?? new PhpHeaderSender();
    }

    /**
     * Sets a header value, replacing any previous values
     *
     * @param string $header Header name (e.g., "Content-Type")
     * @param string $value  Header value to set
     *
     * @return void
     */
    public function set(string $header, string $value): void {
        $this->validate($header, $value);
        $this->headers[$header] = [trim($value)];
    }

    /**
     * Adds an additional value to a header
     *
     * Useful for headers that accept multiple values (e.g., Vary, Link).
     * If the header doesn't exist, creates it.
     *
     * @param string $header Header name to add to
     * @param string $value  Value to append
     *
     * @return void
     */
    public function add(string $header, string $value): void {
        $this->validate($header, $value);
        if (!array_key_exists($header, $this->headers)) {
            $this->headers[$header] = [];
        }
        $this->headers[$header][] = trim($value);
    }

    /**
     * Replaces a specific header value or adds if not found
     *
     * Searches for old_value in the header's values and replaces it with
     * new_value. If old_value doesn't exist, appends new_value.
     *
     * @param string $header    Header name to modify
     * @param string $old_value Value to search for and replace
     * @param string $new_value Replacement value
     *
     * @return void
     */
    public function replace(string $header, string $old_value, string $new_value): void {
        $this->validate($header, $new_value);
        if (!array_key_exists($header, $this->headers)) {
            $this->headers[$header] = [];
        }
        $key = array_search($old_value, $this->headers[$header]);
        if ($key !== false) {
            $this->headers[$header][$key] = $new_value;
        } else {
            $this->headers[$header][] = $new_value;
        }
    }

    /**
     * Removes a header or a specific value from it
     *
     * When value is null, removes all values for the header.
     * When value is specified, removes only that value from the header.
     *
     * @param string      $header Header name to remove from
     * @param string|null $value  Optional specific value to remove
     *
     * @return void
     */
    public function remove(string $header, ?string $value = null): void {
        if (array_key_exists($header, $this->headers)) {
            if ($value !== null) {
                $key = array_search($value, $this->headers[$header]);
                if ($key !== false) {
                    unset($this->headers[$header][$key]);
                }
                $this->headers[$header] = array_values($this->headers[$header]);
                // Remove header entirely if no values left
                if (empty($this->headers[$header])) {
                    unset($this->headers[$header]);
                }
            } else {
                unset($this->headers[$header]);
            }
        }
    }

    /**
     * Clears all queued headers
     *
     * @return void
     */
    public function removeAll(): void {
        $this->headers = [];
    }

    /**
     * Gets headers in raw or formatted form
     *
     * Raw form returns internal structure: ['Header' => ['val1', 'val2']].
     * Formatted form returns array ready for header() calls: ['Header: val1,val2'].
     *
     * @param bool $raw If true, returns raw array structure. If false,
     *                  returns formatted strings for header() function
     *
     * @return array<string, array<string>>|array<string> Raw or formatted headers
     */
    public function getHeaders(bool $raw = false): array {
        if ($raw) {
            $headers = $this->headers;
        } else {
            $headers = [];
            foreach ($this->headers as $header => $values) {
                if (!empty($values)) {
                    $headers[] = "$header: ".implode(",", $values);
                }
            }
        }
        return $headers;
    }

    /**
     * Callback that sends queued headers to the client
     *
     * Called automatically when PHP is ready to send headers. Sends all
     * queued headers via HeaderSender, then clears the queue.
     *
     * @return void
     */
    public function sendCallback(): void {
        $headers = $this->getHeaders();
        foreach ($headers as $value) {
            $this->sender->send($value);
        }
        $this->headers = [];
    }

    /**
     * Validates header name and value
     *
     * Checks if the header is in the disallowed list (e.g., Set-Cookie).
     * Triggers fatal error if validation fails.
     *
     * @param string $header Header name to validate
     * @param string $value  Value to validate (currently unused but reserved)
     *
     * @return void
     */
    protected function validate(string $header, string $value): void {
        if (in_array($header, $this->disallowed_headers)) {
            trigger_error("You can not set the $header using ".__CLASS__.".", E_USER_ERROR);
        }
    }
}
