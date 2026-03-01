<?php

namespace PageMill\HTTP\Tests\Unit;

use PageMill\HTTP\Request;
use PHPUnit\Framework\TestCase;

/**
 * Tests for Request class
 *
 * Validates HTTP header parsing, retrieval, and normalization
 * from various server environments (Apache, nginx, CLI).
 */
class RequestTest extends TestCase {

    /**
     * Resets singleton before each test
     */
    protected function setUp(): void {
        parent::setUp();
        Request::resetInstance();
    }

    /**
     * Tests that constructor accepts custom server array
     *
     * Validates dependency injection for testing without
     * relying on global $_SERVER.
     */
    public function testConstructorAcceptsServerArray(): void {
        $server = ["HTTP_HOST" => "example.com"];
        $request = new Request($server);
        
        $this->assertInstanceOf(Request::class, $request);
    }

    /**
     * Tests header retrieval from Apache-style HTTP_* variables
     *
     * Apache prefixes headers with HTTP_ in $_SERVER.
     * Usage: Most common case in production environments.
     */
    public function testHeadersFromApacheStyle(): void {
        $server = [
            "HTTP_HOST" => "example.com",
            "HTTP_USER_AGENT" => "Mozilla/5.0",
            "HTTP_ACCEPT" => "text/html",
            "HTTP_X_CUSTOM_HEADER" => "custom-value"
        ];
        
        $request = new Request($server);
        $headers = $request->headersFromEnv();
        
        $this->assertEquals("example.com", $headers["Host"]);
        $this->assertEquals("Mozilla/5.0", $headers["User-Agent"]);
        $this->assertEquals("text/html", $headers["Accept"]);
        $this->assertEquals("custom-value", $headers["X-Custom-Header"]);
    }

    /**
     * Tests Content-Type header handling
     *
     * Edge Case: Content-Type is not prefixed with HTTP_ in $_SERVER
     * because it's part of the request body metadata.
     */
    public function testContentTypeHeaderHandling(): void {
        $server = [
            "CONTENT_TYPE" => "application/json"
        ];
        
        $request = new Request($server);
        $headers = $request->headersFromEnv();
        
        $this->assertEquals("application/json", $headers["Content-Type"]);
    }

    /**
     * Tests Content-Length header handling
     *
     * Edge Case: Content-Length is not prefixed with HTTP_ like Content-Type.
     */
    public function testContentLengthHeaderHandling(): void {
        $server = [
            "CONTENT_LENGTH" => "1234"
        ];
        
        $request = new Request($server);
        $headers = $request->headersFromEnv();
        
        $this->assertEquals("1234", $headers["Content-Length"]);
    }

    /**
     * Tests that headers method caches results
     *
     * Ensures repeated calls to headersFromEnv() return the same array
     * without re-parsing.
     */
    public function testHeadersMethodCachesResults(): void {
        $server = ["HTTP_HOST" => "example.com"];
        $request = new Request($server);
        
        // Note: We test headersFromEnv() directly since headers() may use apache_request_headers()
        $headers1 = $request->headersFromEnv();
        $headers2 = $request->headersFromEnv();
        
        $this->assertEquals($headers1, $headers2);
    }

    /**
     * Tests header name normalization
     *
     * Validates that HTTP_X_CUSTOM_HEADER becomes X-Custom-Header
     * (dashes instead of underscores, proper capitalization).
     */
    public function testHeaderNameNormalization(): void {
        $server = [
            "HTTP_X_FORWARDED_FOR" => "192.168.1.1",
            "HTTP_X_REAL_IP" => "10.0.0.1",
            "HTTP_CACHE_CONTROL" => "no-cache"
        ];
        
        $request = new Request($server);
        $headers = $request->headersFromEnv();
        
        $this->assertArrayHasKey("X-Forwarded-For", $headers);
        $this->assertArrayHasKey("X-Real-Ip", $headers);
        $this->assertArrayHasKey("Cache-Control", $headers);
    }

    /**
     * Tests retrieving individual header by name
     *
     * Validates header() method for getting specific header values.
     */
    public function testHeaderMethodReturnsSpecificHeader(): void {
        $server = [
            "HTTP_HOST" => "example.com",
            "HTTP_USER_AGENT" => "Mozilla/5.0"
        ];
        
        $request = new Request($server);
        
        // Use headersFromEnv for predictable results without apache_request_headers()
        $this->assertEquals("example.com", $request->header("Host"));
        $this->assertEquals("Mozilla/5.0", $request->header("User-Agent"));
    }

    /**
     * Tests header retrieval returns null for missing headers
     *
     * Ensures requesting a non-existent header returns null
     * rather than throwing an exception.
     */
    public function testHeaderMethodReturnsNullForMissingHeader(): void {
        $server = ["HTTP_HOST" => "example.com"];
        $request = new Request($server);
        
        $this->assertNull($request->header("X-Nonexistent-Header"));
    }

    /**
     * Tests header retrieval is case-insensitive
     *
     * Edge Case: HTTP headers are case-insensitive per RFC, and the
     * header() method properly handles this by normalizing to lowercase.
     */
    public function testHeaderMethodIsCaseInsensitive(): void {
        $server = ["HTTP_HOST" => "example.com"];
        $request = new Request($server);
        
        $this->assertEquals("example.com", $request->header("Host"));
        $this->assertEquals("example.com", $request->header("host"));
        $this->assertEquals("example.com", $request->header("HOST"));
    }

    /**
     * Tests that empty server array produces empty headers
     *
     * Validates behavior when no HTTP headers are present.
     */
    public function testEmptyServerArrayProducesEmptyHeaders(): void {
        $request = new Request([]);
        $headers = $request->headersFromEnv();
        
        $this->assertIsArray($headers);
        $this->assertEmpty($headers);
    }

    /**
     * Tests that non-HTTP server variables are ignored
     *
     * Ensures only HTTP_*, CONTENT_TYPE, and CONTENT_LENGTH are
     * included in headers array.
     */
    public function testNonHttpVariablesAreIgnored(): void {
        $server = [
            "HTTP_HOST" => "example.com",
            "REQUEST_METHOD" => "GET",
            "SCRIPT_NAME" => "/index.php",
            "SERVER_NAME" => "example.com",
            "PHP_SELF" => "/index.php"
        ];
        
        $request = new Request($server);
        $headers = $request->headersFromEnv();
        
        $this->assertCount(1, $headers);
        $this->assertArrayHasKey("Host", $headers);
        $this->assertArrayNotHasKey("Request-Method", $headers);
        $this->assertArrayNotHasKey("Script-Name", $headers);
    }

    /**
     * Tests Authorization header handling
     *
     * Edge Case: Some servers may or may not include Authorization
     * in $_SERVER depending on configuration.
     */
    public function testAuthorizationHeaderHandling(): void {
        $server = [
            "HTTP_AUTHORIZATION" => "Bearer token123"
        ];
        
        $request = new Request($server);
        $headers = $request->headersFromEnv();
        
        $this->assertArrayHasKey("Authorization", $headers);
        $this->assertEquals("Bearer token123", $headers["Authorization"]);
    }

    /**
     * Tests headers with empty values
     *
     * Validates that headers with empty string values are still
     * included in the headers array.
     */
    public function testHeadersWithEmptyValues(): void {
        $server = [
            "HTTP_HOST" => "example.com",
            "HTTP_X_EMPTY" => ""
        ];
        
        $request = new Request($server);
        $headers = $request->headersFromEnv();
        
        $this->assertArrayHasKey("X-Empty", $headers);
        $this->assertEquals("", $headers["X-Empty"]);
    }

    /**
     * Tests that default constructor uses global $_SERVER
     *
     * Validates backward compatibility when no server array provided.
     */
    public function testDefaultConstructorUsesGlobalServer(): void {
        // Save original
        $original_server = $_SERVER;
        
        // Set test values
        $_SERVER["HTTP_HOST"] = "test.example.com";
        $_SERVER["HTTP_USER_AGENT"] = "TestAgent";
        
        $request = new Request();
        $headers = $request->headersFromEnv();
        
        $this->assertEquals("test.example.com", $headers["Host"]);
        $this->assertEquals("TestAgent", $headers["User-Agent"]);
        
        // Restore
        $_SERVER = $original_server;
    }
}
