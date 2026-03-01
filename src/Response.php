<?php

namespace PageMill\HTTP;

use PageMill\Accept\Accept;
use PageMill\HTTP\Response\Headers;
use PageMill\HTTP\Traits\Singleton;
use PageMill\HTTP\Environment\ResponseEnvironment;
use PageMill\HTTP\Environment\ProductionEnvironment;

/**
 * HTTP Response handler
 *
 * Manages HTTP response operations including status codes, redirects,
 * caching, content-type, CORS/access control, and error document handling.
 */
class Response extends HTTP {

    use Singleton;

    /**
     * The location on disk where error documents can be located. It defaults
     * to $_SERVER["DOCUMENT_ROOT"] when it is not empty.
     * @var string|null
     */
    protected ?string $error_doc_root = null;

    /**
     * An array of status codes and the error documents that should be used
     * for those statuses. The key can be a full code or a partial. The files
     * will be looked for in the $error_doc_root directory.
     *
     * For example, for 400 errors, `400` can used or for all errors 400
     * through 499, `4*` could be used.
     *
     * A default value with a key of `*` can be defined as well.
     *
     * @var array<string, string>
     */
    protected array $error_docs = [
        "*" => "maint.htm"
    ];

    /**
     * Response Headers object
     *
     * @var Headers
     */
    protected Headers $headers;

    /**
     * Environment abstraction for PHP global functions
     *
     * @var ResponseEnvironment
     */
    protected ResponseEnvironment $env;

    /**
     * Request instance for accessing request data
     *
     * @var Request|null
     */
    protected ?Request $request = null;

    /**
     * Creates the HTTP Response object
     *
     * @param string|null                $error_doc_root Optional directory where error
     *                                                   documents are located
     * @param array<string, string>|null $error_docs     Optional array of error documents to
     *                                                   use for specific error codes
     * @param Headers|null               $header_obj     Optional Headers object for testing
     * @param ResponseEnvironment|null   $env            Optional environment for testing
     * @param Request|null               $request        Optional Request instance
     */
    public function __construct(?string $error_doc_root = null, ?array $error_docs = null, ?Headers $header_obj = null, ?ResponseEnvironment $env = null, ?Request $request = null) {

        if (!is_null($error_doc_root)) {
            $this->error_doc_root = $error_doc_root;
        } elseif (!empty($env ? $env->getServerVar("DOCUMENT_ROOT") : $_SERVER["DOCUMENT_ROOT"] ?? null)) {
            $this->error_doc_root = $env ? $env->getServerVar("DOCUMENT_ROOT") : $_SERVER["DOCUMENT_ROOT"];
        }

        if (!is_null($error_docs)) {
            $this->error_docs = $error_docs;
        }

        if (empty($header_obj)) {
            $this->headers = Headers::init();
        } else {
            $this->headers = $header_obj;
        }

        $this->env = $env ?? new ProductionEnvironment();
        $this->request = $request;
    }

    /**
     * Issues an HTTP error status and optionally shows an error document
     *
     * When an error document is requested, this method will exit the script
     * after sending the appropriate response based on Accept headers.
     *
     * @param int          $status    HTTP error status code (400-599)
     * @param bool|string  $error_doc If true, generates error document and exits.
     *                                If string, uses as base filename for HTML error
     *                                page (e.g., "error_page" for error_page.html)
     *
     * @return int|null Returns previous status code when no error document requested,
     *                  otherwise exits script
     *
     * @throws \LogicException If status is not in valid error range (400-599)
     */
    public function error(int $status, bool|string $error_doc = true): ?int {

        $this->checkHeadersSent();

        if ($status < 400 || $status > 599) {
            throw new \LogicException("HTTP error status codes range from 400 to 599");
        }

        $previous_status = $this->status($status);

        if (!empty($error_doc)) {

            $accept = new Accept();
            $type = $accept->determine(
                [
                    self::CONTENT_TYPE_HTML,
                    self::CONTENT_TYPE_CSS,
                    self::CONTENT_TYPE_JAVASCRIPT,
                    self::CONTENT_TYPE_JSON,
                    self::CONTENT_TYPE_XML,
                    self::CONTENT_TYPE_DNJSON
                ]
            );

            if ($type === false) {
                $type = self::CONTENT_TYPE_HTML;
            }

            $this->contentType($type);

            switch ($type) {

                case self::CONTENT_TYPE_CSS:
                case self::CONTENT_TYPE_JAVASCRIPT:
                    echo "/* $status - ".self::$status_codes[$status]." */";
                    break;

                case self::CONTENT_TYPE_JSON:
                    $error = [
                        "error" => [
                            "status" => $status,
                            "description" => self::$status_codes[$status]
                        ]
                    ];

                    echo json_encode($error);

                    break;

                case self::CONTENT_TYPE_XML:
                    echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
                    echo "<error>\n";
                    echo "    <status>$status</status>\n";
                    echo "    <description>".self::$status_codes[$status]."</description>\n";
                    echo "</error>\n";
                    break;

                case self::CONTENT_TYPE_DNJSON:
                    $error = [
                        "success" => false,
                        "html" => "",
                        "scripts" => [],
                        "uri" => $this->env->getServerVar("REQUEST_URI") ?? ""
                    ];

                    echo json_encode($error);
                    break;

                case self::CONTENT_TYPE_HTML:

                    $status_family = substr($status, 0, 1). "*";
                    $status_block  = substr($status, 0, 2). "*";

                    $possible_error_docs = [];
                    if (is_string($error_doc)) {
                        $possible_error_docs[] = $error_doc;
                        $possible_error_docs[] = "$this->error_doc_root/$error_doc.html";
                    }

                    $possible_error_docs[] = "$this->error_doc_root/$status.html";

                    if (isset($this->error_docs[$status_family])) {
                        $possible_error_docs[] = "$this->error_doc_root/".$this->error_docs[$status_family];
                    }
                    if (isset($this->error_docs[$status_block])) {
                        $possible_error_docs[] = "$this->error_doc_root/".$this->error_docs[$status_block];
                    }

                    if (isset($this->error_docs["*"])) {
                        $possible_error_docs[] = "$this->error_doc_root/".$this->error_docs["*"];
                    }

                    $error_doc_found = false;
                    foreach ($possible_error_docs as $error_doc) {
                        if (file_exists($error_doc)) {
                            include $error_doc;
                            $error_doc_found = true;
                            break;
                        }
                    }

                    if (!$error_doc_found) {
                        ?><!doctype html>
                        <html>
                            <head>
                                <title><?=$status?> <?=self::$status_codes[$status]?></title>
                            </head>
                            <body>
                            <?=$status?> <?=self::$status_codes[$status]?>
                            </body>
                        </html><?php
                    }
                    break;
            }

            $this->env->terminateRequest();
        }

        return $previous_status;
    }

    /**
     * Sets or gets the HTTP status for the current request
     *
     * When called with no arguments, returns current status. When status is
     * provided, sets the HTTP response code. Special handling for 204 No Content
     * which disables compression and drains output buffers.
     *
     * @param int|null $status HTTP status code (use class constants), or null to get current
     * @param bool     $silent If true, suppresses errors about already-set status
     *                         (useful in error document pages themselves)
     *
     * @return int|null Returns previous status code, or null for 204 No Content
     *
     * @throws \LogicException If status code is not recognized
     */
    public function status(?int $status = null, bool $silent = false): ?int {

        if ($status === null && func_num_args() == 0) {
            $previous_status = $this->env->getResponseCode();
        } else {

            $this->checkHeadersSent();

            if (isset(self::$status_codes[$status])) {
                $previous_status = $this->env->setResponseCode($status);

                // If settting 204 No Content, we need to disable compression
                // and drain all the output buffers. Calling code should not
                // send any output after setting this status.
                if ($status == self::NO_CONTENT) {
                    $this->env->setIni("zlib.output_compression", "Off");

                    // drain the output buffer
                    while ($ob_handlers = $this->env->getOutputHandlers()) {
                        $this->env->endCleanOutput();
                    }
                    $this->env->flush();

                    return null;
                }
            } else {
                throw new \LogicException("Unknown status $status");
            }
        }

        return $previous_status;
    }

    /**
     * Sends redirect headers and exits the script
     *
     * Validates the redirect status code and URL, then sends appropriate
     * Location header. Script execution terminates after calling this method.
     *
     * @param string $url    Target URL for redirect
     * @param int    $status HTTP redirect status code (defaults to 302 Found)
     *
     * @return void This method always exits the script
     *
     * @throws \LogicException If status is not a valid redirect code (201 or 300-399 except 304)
     */
    public function redirect(string $url, int $status = self::FOUND): void {

        $this->checkHeadersSent();

        if ($status == 201 || ($status >=300 && $status <=399 && $status != 304)) {
            if (empty($url)) {
                $this->status(self::NOT_FOUND);
                trigger_error("Empty URL provided.", E_USER_WARNING);
                $this->error(self::NOT_FOUND);
            }

            $this->status($status);
            $this->headers->set("Location", $url);
            $this->env->terminateRequest();
        } else {
            throw new \LogicException("Invalid redirect status $status");
        }
    }


    /**
     * Sends appropriate cache control headers
     *
     * For TTL <= 0, sends no-cache headers. Otherwise sends caching headers
     * with max-age, Expires, and Last-Modified values.
     *
     * @param int               $ttl           Cache lifetime in seconds, or 0/self::NOCACHE
     *                                         to disable caching
     * @param int|string|null   $last_modified Unix timestamp or parseable datetime string.
     *                                         Defaults to current time. Only used when TTL > 0
     *
     * @return void
     *
     * @throws \LogicException If TTL is not numeric or last_modified cannot be parsed
     */
    public function cache(int $ttl, int|string|null $last_modified = null): void {

        if (!is_numeric($ttl)) {
            throw new \LogicException("Invalid ttl $ttl");
        }

        $this->checkHeadersSent();

        if ($ttl<=0 || $ttl==self::NOCACHE) {
            $this->headers->set("Cache-Control", "protected, no-cache, no-store");
            $this->headers->set("Pragma", "no-cache");
            $this->headers->set("Expires", "0");
        } else {
            if (!is_null($last_modified)) {
                $int_last_modified = (int)$last_modified;
                if (!is_int($last_modified)) {
                    $int_last_modified = strtotime($last_modified);
                    if ($int_last_modified === false) {
                        throw new \LogicException("Invalid last modified value $last_modified");
                    }
                }
            } else {
                $int_last_modified = time();
            }
            $this->headers->set("Cache-Control", "max-age=$ttl");
            $this->headers->set("Expires", gmdate("r", time()+$ttl));
            $this->headers->set("Last-Modified", gmdate("r", $int_last_modified));
        }
    }


    /**
     * Sets or gets the response content type
     *
     * When called with no arguments, returns current content type. When type
     * is provided, sets Content-Type header with optional charset.
     *
     * @param string|null $type    One of the CONTENT_TYPE_* constants, or null to get current
     * @param string|null $charset Character set (e.g., "utf-8"). Uses default if not specified
     *
     * @return string Returns previous content type
     *
     * @throws \LogicException If content type is not recognized
     */
    public function contentType(?string $type = null, ?string $charset = null): string {

        $current_content_type = $this->env->getIni("default_mimetype");

        if (func_num_args() > 0) {

            $this->checkHeadersSent();

            if (!isset($this->content_types[$type])) {
                throw new \LogicException("Invalid content type $type");
            }

            $this->env->setIni("default_mimetype", $type);

            if (!empty($charset)) {
                $this->env->setIni("default_charset", $charset);
            }

            $charset = $this->env->getIni("default_charset");

            $this->headers->set("Content-Type", "$type; charset=$charset");
        }

        return $current_content_type;
    }

    /**
     * Handles CORS (Cross-Origin Resource Sharing) access control
     *
     * Checks incoming Origin header against allowed hosts and schemes. If matched,
     * sends appropriate Access-Control-* headers. Supports subdomain matching
     * (e.g., "example.com" matches "www.example.com").
     *
     * Automatically handles OPTIONS preflight requests by returning 204 and exiting.
     *
     * See: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
     *
     * @param array<string>  $allowed_hosts           Allowed hostnames (supports subdomain matching)
     * @param array<string>  $allowed_schemes         Allowed schemes (default: ["https"])
     * @param string         $valid_methods           Comma-separated HTTP methods
     * @param int            $max_age                 Seconds to cache preflight (default: 86400)
     * @param string|null    $control_request_headers Custom allowed headers, or null to echo
     *                                                client's Access-Control-Request-Headers
     *
     * @return bool True if origin is allowed, false otherwise
     */
    public function accessControl(array $allowed_hosts, array $allowed_schemes = ["https"], string $valid_methods = "GET, POST, PUT, OPTIONS, DELETE", int $max_age = 86400, ?string $control_request_headers = null): bool {

        $this->checkHeadersSent();

        /**
         * Always send the Vary header so that caches know the difference
         * between requests that don't have the Access headers and ones that
         * do get the headers.
         */
        $this->headers->set("Vary", "Origin");

        $allow = false;

        $request = $this->request ?? Request::init();
        $origin = $request->header("Origin");
        if (!empty($origin)) {
            $allow = $this->accessAllowed($origin, $allowed_hosts, $allowed_schemes);
            if ($allow) {
                $this->headers->set("Access-Control-Allow-Origin", $origin);
                $this->headers->set("Access-Control-Allow-Credentials", "true");
                $this->headers->set("Access-Control-Allow-Methods", $valid_methods);
                $this->headers->set("Access-Control-Max-Age", $max_age);

                if (empty($control_request_headers)) {
                    $control_request_headers = $request->header("Access-Control-Request-Headers");
                }

                if (!empty($control_request_headers)) {
                    $this->headers->set("Access-Control-Allow-Headers", $control_request_headers);
                }

                // if this is pre-flight request, return a 204 and exit
                if ($this->env->getServerVar("REQUEST_METHOD") == "OPTIONS") {
                    $this->status(HTTP::NO_CONTENT);
                    $this->env->terminateRequest();
                }
            }
        }

        return $allow;
    }

    /**
     * Determines if origin URL matches allowed hosts and schemes
     *
     * This exists primarily for unit testing the accessControl logic.
     * Supports both exact hostname matches and subdomain matching.
     *
     * @see accessControl()
     *
     * @param string         $origin          Origin URL to validate
     * @param array<string>  $allowed_hosts   Allowed hostnames
     * @param array<string>  $allowed_schemes Allowed URL schemes
     *
     * @return bool True if origin matches both an allowed host and scheme
     */
    public function accessAllowed(string $origin, array $allowed_hosts, array $allowed_schemes): bool {
        $allow = false;
        $url = parse_url($origin);
        if (isset($url["host"]) && $url["scheme"]) {
            foreach ($allowed_hosts as $allowed_host) {
                if (
                    // exact match
                    $url["host"] == $allowed_host ||
                    // subdomain match
                    substr($url["host"], (strlen($allowed_host) + 1)*-1) == ".".$allowed_host
                ) {
                    $allow = true;
                    break;
                }
            }
            if ($allow) {
                $allow = false;
                foreach ($allowed_schemes as $allowed_scheme) {
                    if ($url["scheme"] == $allowed_scheme) {
                        $allow = true;
                        break;
                    }
                }
            }
        }
        return $allow;
    }

    /**
     * Validates that headers have not been sent yet
     *
     * Helper for HTTP methods that need to modify headers. Throws exception
     * if headers were already sent to the client.
     *
     * @return void
     *
     * @throws \LogicException If headers have already been sent
     */
    protected function checkHeadersSent(): void {
        if ($this->env->headersSent()) {
            throw new \LogicException("Headers already sent, you can't do this now.");
        }
    }
}
