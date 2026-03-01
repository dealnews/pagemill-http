<?php

namespace PageMill\HTTP\Tests\Unit;

use PageMill\HTTP\HTTP;
use PageMill\HTTP\Request;
use PageMill\HTTP\Response;
use PageMill\HTTP\Response\Headers;
use PageMill\HTTP\Tests\Helpers\TestEnvironment;
use PageMill\HTTP\Tests\Helpers\TestHeaderSender;
use PHPUnit\Framework\TestCase;

/**
 * Tests for Response class
 *
 * Validates HTTP response operations including status codes, redirects,
 * content-type, caching, CORS, and error handling.
 */
class ResponseTest extends TestCase {

    protected Response $response;
    protected TestEnvironment $env;
    protected Headers $headers;
    protected Request $request;

    /**
     * Sets up clean test environment before each test
     */
    protected function setUp(): void {
        parent::setUp();
        Response::resetInstance();
        Headers::resetInstance();
        Request::resetInstance();
        
        $this->env = new TestEnvironment();
        $sender = new TestHeaderSender();
        $this->headers = new Headers(null, $sender);
        $this->request = new Request([]);
        
        $this->response = new Response(
            null, 
            null, 
            $this->headers, 
            $this->env,
            $this->request
        );
    }

    /**
     * Tests setting HTTP status code
     *
     * Validates that status() sets the response code via environment.
     */
    public function testStatusSetsResponseCode(): void {
        $previous = $this->response->status(HTTP::NOT_FOUND);
        
        $this->assertEquals(200, $previous);
        $this->assertEquals(404, $this->env->getResponseCode());
    }

    /**
     * Tests getting current status code
     *
     * Validates that status() with no args returns current code.
     */
    public function testStatusGetsCurrentCode(): void {
        $this->env->setResponseCode(404);
        
        $current = $this->response->status();
        
        $this->assertEquals(404, $current);
    }

    /**
     * Tests 204 No Content special handling
     *
     * Edge Case: Setting 204 should disable compression and
     * drain output buffers, then return null.
     */
    public function testStatus204DisablesCompression(): void {
        $result = $this->response->status(HTTP::NO_CONTENT);
        
        $this->assertNull($result);
        $this->assertEquals("Off", $this->env->getIni("zlib.output_compression"));
        $this->assertEquals(204, $this->env->getResponseCode());
    }

    /**
     * Tests invalid status code throws exception
     *
     * Edge Case: Unknown status codes should be rejected.
     */
    public function testInvalidStatusCodeThrowsException(): void {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("Unknown status");
        
        $this->response->status(999);
    }

    /**
     * Tests basic redirect
     *
     * Validates that redirect() sets Location header and terminates.
     */
    public function testRedirectSetsLocationAndTerminates(): void {
        $this->response->redirect("https://example.com");
        
        $this->assertTrue($this->env->wasTerminated());
        $this->assertEquals(302, $this->env->getResponseCode());
        
        $headers = $this->headers->getHeaders(true);
        $this->assertEquals(["https://example.com"], $headers["Location"]);
    }

    /**
     * Tests redirect with custom status
     *
     * Validates support for 301, 303, 307, 308 redirects.
     */
    public function testRedirectWithCustomStatus(): void {
        $this->response->redirect("https://example.com", HTTP::MOVED_PERMANENTLY);
        
        $this->assertEquals(301, $this->env->getResponseCode());
    }

    /**
     * Tests redirect with invalid status throws exception
     *
     * Edge Case: Only 3xx codes are valid for redirects.
     */
    public function testRedirectWithInvalidStatusThrowsException(): void {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("Invalid redirect status");
        
        $this->response->redirect("https://example.com", HTTP::OK);
    }

    /**
     * Tests setting content type
     *
     * Validates that contentType() sets the header and ini values.
     */
    public function testContentTypeSetsHeader(): void {
        // Initial mimetype may vary, just verify it changes
        $this->response->contentType(HTTP::CONTENT_TYPE_JSON);
        
        $this->assertEquals("application/json", $this->env->getIni("default_mimetype"));
        
        $headers = $this->headers->getHeaders(true);
        $this->assertArrayHasKey("Content-Type", $headers);
        $this->assertStringContainsString("application/json", $headers["Content-Type"][0]);
    }

    /**
     * Tests content type with custom charset
     *
     * Validates charset parameter is included in header.
     */
    public function testContentTypeWithCharset(): void {
        $this->response->contentType(HTTP::CONTENT_TYPE_HTML, "iso-8859-1");
        
        $this->assertEquals("iso-8859-1", $this->env->getIni("default_charset"));
        
        $formatted = $this->headers->getHeaders(false);
        $this->assertStringContainsString("charset=iso-8859-1", $formatted[0]);
    }

    /**
     * Tests getting current content type
     *
     * Validates contentType() with no args returns current type.
     */
    public function testContentTypeGetsCurrent(): void {
        $this->env->setIni("default_mimetype", "application/json");
        
        $current = $this->response->contentType();
        
        $this->assertEquals("application/json", $current);
    }

    /**
     * Tests invalid content type throws exception
     *
     * Edge Case: Only registered content types are allowed.
     */
    public function testInvalidContentTypeThrowsException(): void {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("Invalid content type");
        
        $this->response->contentType("invalid/type");
    }

    /**
     * Tests CORS with valid origin
     *
     * Validates that accessControl() allows a valid origin and sets headers.
     * Note: This test must ensure it doesn't leak state to other tests.
     */
    public function testAccessControlAllowsValidOrigin(): void {
        // Use fresh request with origin
        $request = new Request([
            "HTTP_ORIGIN" => "https://example.com"
        ]);
        $response = new Response(null, null, $this->headers, $this->env, $request);
        
        $allowed = $response->accessControl(["example.com"]);
        
        $this->assertTrue($allowed);
        
        $headers = $this->headers->getHeaders(true);
        $this->assertArrayHasKey("Access-Control-Allow-Origin", $headers);
        $this->assertArrayHasKey("Access-Control-Allow-Credentials", $headers);
    }

    /**
     * Tests CORS with disallowed origin
     *
     * Edge Case: Origins not in allowed list should be rejected.
     * Note: The subdomain matching checks if host ENDS with ".allowed_host".
     */
    public function testAccessControlRejectsInvalidOrigin(): void {
        $this->request = new Request([
            "HTTP_ORIGIN" => "https://notexample.com"  // Different domain entirely
        ]);
        $this->response = new Response(null, null, $this->headers, $this->env, $this->request);
        
        $allowed = $this->response->accessControl(["example.com"]);
        
        $this->assertFalse($allowed, "Different origin should be rejected");
        
        // Verify Access-Control headers were NOT set
        $headers = $this->headers->getHeaders(true);
        $this->assertArrayNotHasKey("Access-Control-Allow-Origin", $headers);
    }

    /**
     * Tests CORS preflight handling
     *
     * Edge Case: OPTIONS requests should return 204 and terminate.
     */
    public function testAccessControlHandlesPreflight(): void {
        $this->env->setServerVar("REQUEST_METHOD", "OPTIONS");
        $this->request = new Request([
            "HTTP_ORIGIN" => "https://example.com"
        ]);
        $this->response = new Response(null, null, $this->headers, $this->env, $this->request);
        
        $this->response->accessControl(["example.com"]);
        
        $this->assertTrue($this->env->wasTerminated());
        $this->assertEquals(204, $this->env->getResponseCode());
    }

    /**
     * Tests CORS with no origin header
     *
     * Edge Case: When there's no Origin header, CORS check returns false.
     * Creates new instances to avoid state bleed.
     */
    public function testAccessControlWithNoOrigin(): void {
        // Create fresh instances for this test
        $sender = new TestHeaderSender();
        $headers = new Headers(null, $sender);
        $request = new Request([]);
        $response = new Response(null, null, $headers, $this->env, $request);
        
        $allowed = $response->accessControl(["example.com"]);
        
        // No origin means no CORS check needed, returns false
        $this->assertFalse($allowed);
        
        // Verify Access-Control-Allow-Origin was NOT set
        $headersList = $headers->getHeaders(true);
        $this->assertArrayNotHasKey("Access-Control-Allow-Origin", $headersList);
    }

    /**
     * Tests CORS exact match
     *
     * Validates exact hostname match works with HTTPS scheme.
     */
    public function testAccessControlExactMatch(): void {
        $this->request = new Request([
            "HTTP_ORIGIN" => "https://example.com"
        ]);
        $this->response = new Response(null, null, $this->headers, $this->env, $this->request);
        
        // Default scheme is ["https"], so this should match
        $allowed = $this->response->accessControl(["example.com"], ["https"]);
        
        $this->assertTrue($allowed);
    }

    /**
     * Tests caching with TTL
     *
     * Validates that cache() sets Cache-Control, Expires, Last-Modified.
     */
    public function testCacheSetsHeadersWithTtl(): void {
        $last_modified = time() - 3600;
        
        $this->response->cache(3600, $last_modified);
        
        $headers = $this->headers->getHeaders(true);
        $this->assertArrayHasKey("Cache-Control", $headers);
        $this->assertArrayHasKey("Expires", $headers);
        $this->assertArrayHasKey("Last-Modified", $headers);
        $this->assertStringContainsString("max-age=3600", $headers["Cache-Control"][0]);
    }

    /**
     * Tests no-cache headers
     *
     * Validates that cache(0) disables caching.
     */
    public function testCacheDisablesCaching(): void {
        $this->response->cache(0);
        
        $headers = $this->headers->getHeaders(true);
        $this->assertArrayHasKey("Cache-Control", $headers);
        $this->assertArrayHasKey("Pragma", $headers);
        $this->assertArrayHasKey("Expires", $headers);
        $this->assertStringContainsString("no-cache", $headers["Cache-Control"][0]);
        $this->assertStringContainsString("no-store", $headers["Cache-Control"][0]);
        $this->assertEquals("no-cache", $headers["Pragma"][0]);
        $this->assertEquals("0", $headers["Expires"][0]);
    }

    /**
     * Tests NOCACHE constant
     *
     * Validates that cache(NOCACHE) disables caching.
     */
    public function testCacheWithNocacheConstant(): void {
        $this->response->cache(HTTP::NOCACHE);
        
        $headers = $this->headers->getHeaders(true);
        $this->assertStringContainsString("no-cache", $headers["Cache-Control"][0]);
    }

    /**
     * Tests negative TTL
     *
     * Edge Case: Negative TTL should also disable caching.
     */
    public function testCacheWithNegativeTtl(): void {
        $this->response->cache(-1);
        
        $headers = $this->headers->getHeaders(true);
        $this->assertStringContainsString("no-cache", $headers["Cache-Control"][0]);
    }

    /**
     * Tests cache with default last modified
     *
     * Validates that cache() uses current time when last_modified is null.
     */
    public function testCacheWithDefaultLastModified(): void {
        $before = time();
        $this->response->cache(3600);
        $after = time();
        
        $headers = $this->headers->getHeaders(true);
        $this->assertArrayHasKey("Last-Modified", $headers);
        
        // Parse the Last-Modified date and verify it's between before/after
        $last_modified_str = $headers["Last-Modified"][0];
        $last_modified_time = strtotime($last_modified_str);
        $this->assertGreaterThanOrEqual($before, $last_modified_time);
        $this->assertLessThanOrEqual($after, $last_modified_time);
    }

    /**
     * Tests cache with string last modified
     *
     * Validates that cache() accepts datetime strings.
     */
    public function testCacheWithStringLastModified(): void {
        $this->response->cache(3600, "2026-01-01 00:00:00");
        
        $headers = $this->headers->getHeaders(true);
        $this->assertArrayHasKey("Last-Modified", $headers);
        
        $last_modified_time = strtotime($headers["Last-Modified"][0]);
        $expected_time = strtotime("2026-01-01 00:00:00");
        $this->assertEquals($expected_time, $last_modified_time);
    }

    /**
     * Tests cache with invalid last modified
     *
     * Edge Case: Invalid datetime strings should throw exception.
     */
    public function testCacheWithInvalidLastModifiedThrowsException(): void {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("Invalid last modified value");
        
        $this->response->cache(3600, "not a valid date");
    }

    /**
     * Tests cache Expires header calculation
     *
     * Validates that Expires is set to current time + TTL.
     */
    public function testCacheExpiresHeaderCalculation(): void {
        $before = time() + 7200;
        $this->response->cache(7200, time());
        $after = time() + 7200;
        
        $headers = $this->headers->getHeaders(true);
        $expires_time = strtotime($headers["Expires"][0]);
        
        $this->assertGreaterThanOrEqual($before, $expires_time);
        $this->assertLessThanOrEqual($after, $expires_time);
    }

    /**
     * Tests checkHeadersSent throws exception
     *
     * Validates that attempting operations after headers sent fails.
     */
    public function testCheckHeadersSentThrowsException(): void {
        $this->env->setHeadersSent(true);
        
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("Headers already sent");
        
        $this->response->status(404);
    }

    /**
     * Tests error sets status code
     *
     * Validates that error() sets the appropriate HTTP status.
     */
    public function testErrorSetsStatusCode(): void {
        // error() without error_doc (false) just sets status
        $previous = $this->response->error(404, false);
        
        $this->assertEquals(200, $previous);
        $this->assertEquals(404, $this->env->getResponseCode());
    }

    /**
     * Tests error with invalid status throws exception
     *
     * Edge Case: Only 4xx and 5xx codes are valid errors.
     */
    public function testErrorWithInvalidStatusThrowsException(): void {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("400 to 599");
        
        $this->response->error(200);
    }

    /**
     * Tests error with document generation terminates
     *
     * Validates that error() with error_doc=true terminates request.
     */
    public function testErrorWithDocumentTerminates(): void {
        ob_start();
        $this->response->error(500, true);
        ob_end_clean();
        
        $this->assertTrue($this->env->wasTerminated());
        $this->assertEquals(500, $this->env->getResponseCode());
    }
}
