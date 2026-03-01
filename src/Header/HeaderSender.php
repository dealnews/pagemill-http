<?php

namespace PageMill\HTTP\Header;

/**
 * Header sending abstraction for testability
 *
 * Abstracts the header() function to allow testing Headers class
 * without actually sending HTTP headers.
 *
 * Implementations:
 * - PhpHeaderSender: Calls real header() function for production
 * - TestHeaderSender: Stores headers in array for unit testing
 */
interface HeaderSender {

    /**
     * Sends an HTTP header
     *
     * @param string $header Header string in "Name: value" format
     *
     * @return void
     */
    public function send(string $header): void;
}
