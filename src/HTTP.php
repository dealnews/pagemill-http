<?php

namespace PageMill\HTTP;

/**
 * Base HTTP class containing constants and shared utilities
 *
 * Provides HTTP status code constants, content-type constants, and
 * status code descriptions for use across Request and Response classes.
 */
class HTTP {

    /**
     * Caching constant for disabling cache
     */
    const NOCACHE = 0;

    /**
     * HTTP Status Code constants
     *
     * See: https://developer.mozilla.org/en-US/docs/Web/HTTP/Status
     *      http://www.w3.org/Protocols/rfc2616/rfc2616-sec10.html
     *      https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status
     */

    // 1xx Informational
    const CONTINUE                        = 100;
    const SWITCHING_PROTOCOLS             = 101;
    const EARLY_HINTS                     = 103;

    // 2xx Success
    const OK                              = 200;
    const CREATED                         = 201;
    const ACCEPTED                        = 202;
    const NON_AUTHORITATIVE_INFORMATION   = 203;
    const NO_CONTENT                      = 204;
    const RESET_CONTENT                   = 205;
    const PARTIAL_CONTENT                 = 206;
    const MULTI_STATUS                    = 207;
    const ALREADY_REPORTED                = 208;
    const IM_USED                         = 226;

    // 3xx Redirection
    const MULTIPLE_CHOICES                = 300;
    const MOVED_PERMANENTLY               = 301;
    const FOUND                           = 302;
    const SEE_OTHER                       = 303;
    const NOT_MODIFIED                    = 304;
    const USE_PROXY                       = 305;
    const TEMPORARY_REDIRECT              = 307;
    const PERMANENT_REDIRECT              = 308;

    // 4xx Client Errors
    const BAD_REQUEST                     = 400;
    const UNAUTHORIZED                    = 401;
    const PAYMENT_REQUIRED                = 402;
    const FORBIDDEN                       = 403;
    const NOT_FOUND                       = 404;
    const METHOD_NOT_ALLOWED              = 405;
    const NOT_ACCEPTABLE                  = 406;
    const PROXY_AUTHENTICATION_REQUIRED   = 407;
    const REQUEST_TIMEOUT                 = 408;
    const CONFLICT                        = 409;
    const GONE                            = 410;
    const LENGTH_REQUIRED                 = 411;
    const PRECONDITION_FAILED             = 412;
    const REQUEST_ENTITY_TOO_LARGE        = 413;
    const REQUEST_URI_TOO_LONG            = 414;
    const UNSUPPORTED_MEDIA_TYPE          = 415;
    const REQUESTED_RANGE_NOT_SATISFIABLE = 416;
    const EXPECTATION_FAILED              = 417;
    const IM_A_TEAPOT                     = 418;
    const MISDIRECTED_REQUEST             = 421;
    const UNPROCESSABLE_ENTITY            = 422;
    const LOCKED                          = 423;
    const FAILED_DEPENDENCY               = 424;
    const TOO_EARLY                       = 425;
    const UPGRADE_REQUIRED                = 426;
    const PRECONDITION_REQUIRED           = 428;
    const TOO_MANY_REQUESTS               = 429;
    const REQUEST_HEADER_FIELDS_TOO_LARGE = 431;
    const NO_RESPONSE                     = 444;
    const UNAVAILABLE_FOR_LEGAL_REASONS   = 451;

    // 5xx Server Errors
    const INTERNAL_SERVER_ERROR           = 500;
    const NOT_IMPLEMENTED                 = 501;
    const BAD_GATEWAY                     = 502;
    const SERVICE_UNAVAILABLE             = 503;
    const GATEWAY_TIMEOUT                 = 504;
    const HTTP_VERSION_NOT_SUPPORTED      = 505;
    const VARIANT_ALSO_NEGOTIATES         = 506;
    const INSUFFICIENT_STORAGE            = 507;
    const LOOP_DETECTED                   = 508;
    const NOT_EXTENDED                    = 510;
    const NETWORK_AUTHENTICATION_REQUIRED = 511;

    /**
     * Human-readable descriptions for HTTP status codes
     *
     * Maps status code integers to their standard description strings.
     *
     * @var array<int, string>
     */
    public static array $status_codes = [
        100 => "Continue",
        101 => "Switching Protocols",
        103 => "Early Hints",

        200 => "OK",
        201 => "Created",
        202 => "Accepted",
        203 => "Non-Authoritative Information",
        204 => "No Content",
        205 => "Reset Content",
        206 => "Partial Content",
        207 => "Multi-Status",
        208 => "Already Reported",
        226 => "IM Used",

        300 => "Multiple Choices",
        301 => "Moved Permanently",
        302 => "Found",
        303 => "See Other",
        304 => "Not Modified",
        305 => "Use Proxy",
        307 => "Temporary Redirect",
        308 => "Permanent Redirect",

        400 => "Bad Request",
        401 => "Unauthorized",
        402 => "Payment Required",
        403 => "Forbidden",
        404 => "Not Found",
        405 => "Method Not Allowed",
        406 => "Not Acceptable",
        407 => "Proxy Authentication Required",
        408 => "Request Timeout",
        409 => "Conflict",
        410 => "Gone",
        411 => "Length Required",
        412 => "Precondition Failed",
        413 => "Request Entity Too Large",
        414 => "Request-URI Too Long",
        415 => "Unsupported Media Type",
        416 => "Requested Range Not Satisfiable",
        417 => "Expectation Failed",
        418 => "I'm a teapot",
        421 => "Misdirected Request",
        422 => "Unprocessable Entity",
        423 => "Locked",
        424 => "Failed Dependency",
        425 => "Too Early",
        426 => "Upgrade Required",
        428 => "Precondition Required",
        429 => "Too Many Requests",
        431 => "Request Header Fields Too Large",
        444 => "No Response",
        451 => "Unavailable For Legal Reasons",

        500 => "Internal Server Error",
        501 => "Not Implemented",
        502 => "Bad Gateway",
        503 => "Service Unavailable",
        504 => "Gateway Timeout",
        505 => "HTTP Version Not Supported",
        506 => "Variant Also Negotiates",
        507 => "Insufficient Storage",
        508 => "Loop Detected",
        510 => "Not Extended",
        511 => "Network Authentication Required",
    ];

    /**
     * Content-Type MIME type constants
     *
     * Standard MIME types for HTTP Content-Type headers.
     */

    const CONTENT_TYPE_HTML       = "text/html";
    const CONTENT_TYPE_JSON       = "application/json";
    const CONTENT_TYPE_JAVASCRIPT = "application/x-javascript";
    const CONTENT_TYPE_XML        = "text/xml";
    const CONTENT_TYPE_APP_XML    = "application/xml";
    const CONTENT_TYPE_CSS        = "text/css";
    const CONTENT_TYPE_CSV        = "text/csv";
    const CONTENT_TYPE_PLAIN      = "text/plain";
    const CONTENT_TYPE_DNJSON     = "dealnews/json";
    const CONTENT_TYPE_IMAGE_GIF  = "image/gif";
    const CONTENT_TYPE_IMAGE_JPEG = "image/jpeg";
    const CONTENT_TYPE_IMAGE_PNG  = "image/png";
    const CONTENT_TYPE_IMAGE_TIFF = "image/tiff";
    const CONTENT_TYPE_VIDEO_MPEG = "video/mpeg";
    const CONTENT_TYPE_VIDEO_MP4  = "video/mp4";
    const CONTENT_TYPE_VIDEO_WEBM = "video/webm";
    const CONTENT_TYPE_AUDIO_MPEG = "audio/mpeg";
    const CONTENT_TYPE_PDF        = "application/pdf";
    const CONTENT_TYPE_POSTCRIPT  = "application/postscript";
    const CONTENT_TYPE_RSS        = "application/rss+xml";  //if you need to debug in browser, switch to: = "application/rss+xml, text/xml;q=0.4";
    const CONTENT_OCTET_STREAM    = "application/octet-stream";


    /**
     * Lookup map of valid content types
     *
     * Used internally to validate content-type strings passed to methods.
     * Keys and values are identical for quick isset() checks.
     *
     * @var array<string, string>
     */
    protected array $content_types = [
        self::CONTENT_TYPE_HTML       => self::CONTENT_TYPE_HTML,
        self::CONTENT_TYPE_JSON       => self::CONTENT_TYPE_JSON,
        self::CONTENT_TYPE_JAVASCRIPT => self::CONTENT_TYPE_JAVASCRIPT,
        self::CONTENT_TYPE_XML        => self::CONTENT_TYPE_XML,
        self::CONTENT_TYPE_APP_XML    => self::CONTENT_TYPE_APP_XML,
        self::CONTENT_TYPE_CSS        => self::CONTENT_TYPE_CSS,
        self::CONTENT_TYPE_CSV        => self::CONTENT_TYPE_CSV,
        self::CONTENT_TYPE_PLAIN      => self::CONTENT_TYPE_PLAIN,
        self::CONTENT_TYPE_DNJSON     => self::CONTENT_TYPE_DNJSON,
        self::CONTENT_TYPE_IMAGE_GIF  => self::CONTENT_TYPE_IMAGE_GIF,
        self::CONTENT_TYPE_IMAGE_JPEG => self::CONTENT_TYPE_IMAGE_JPEG,
        self::CONTENT_TYPE_IMAGE_PNG  => self::CONTENT_TYPE_IMAGE_PNG,
        self::CONTENT_TYPE_IMAGE_TIFF => self::CONTENT_TYPE_IMAGE_TIFF,
        self::CONTENT_TYPE_VIDEO_MPEG => self::CONTENT_TYPE_VIDEO_MPEG,
        self::CONTENT_TYPE_VIDEO_MP4  => self::CONTENT_TYPE_VIDEO_MP4,
        self::CONTENT_TYPE_VIDEO_WEBM => self::CONTENT_TYPE_VIDEO_WEBM,
        self::CONTENT_TYPE_AUDIO_MPEG => self::CONTENT_TYPE_AUDIO_MPEG,
        self::CONTENT_TYPE_PDF        => self::CONTENT_TYPE_PDF,
        self::CONTENT_TYPE_POSTCRIPT  => self::CONTENT_TYPE_POSTCRIPT,
        self::CONTENT_TYPE_RSS        => self::CONTENT_TYPE_RSS,
        self::CONTENT_OCTET_STREAM    => self::CONTENT_OCTET_STREAM
    ];
}
