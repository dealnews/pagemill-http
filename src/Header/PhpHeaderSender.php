<?php

namespace PageMill\HTTP\Header;

/**
 * Production header sender using real header() function
 *
 * This implementation calls PHP's header() function for production use.
 * It's the default sender used by Headers class in normal operation.
 */
class PhpHeaderSender implements HeaderSender {

    /**
     * Sends HTTP header using header() function
     *
     * @param string $header Header string in "Name: value" format
     *
     * @return void
     */
    public function send(string $header): void {
        header($header);
    }
}
