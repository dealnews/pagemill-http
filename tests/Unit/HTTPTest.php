<?php

namespace PageMill\HTTP\Tests\Unit;

use PageMill\HTTP\HTTP;
use PHPUnit\Framework\TestCase;

/**
 * Tests for HTTP constants and static data
 *
 * Validates that HTTP status codes, content types, and related
 * constants are properly defined and complete.
 */
class HTTPTest extends TestCase {

    /**
     * Tests that all standard HTTP status codes are defined as constants
     *
     * Verifies that the class defines constants for common status codes
     * used throughout the codebase.
     */
    public function testStatusCodeConstantsExist(): void {
        $this->assertEquals(200, HTTP::OK);
        $this->assertEquals(201, HTTP::CREATED);
        $this->assertEquals(204, HTTP::NO_CONTENT);
        $this->assertEquals(301, HTTP::MOVED_PERMANENTLY);
        $this->assertEquals(302, HTTP::FOUND);
        $this->assertEquals(304, HTTP::NOT_MODIFIED);
        $this->assertEquals(400, HTTP::BAD_REQUEST);
        $this->assertEquals(401, HTTP::UNAUTHORIZED);
        $this->assertEquals(403, HTTP::FORBIDDEN);
        $this->assertEquals(404, HTTP::NOT_FOUND);
        $this->assertEquals(500, HTTP::INTERNAL_SERVER_ERROR);
        $this->assertEquals(503, HTTP::SERVICE_UNAVAILABLE);
    }

    /**
     * Tests that the status_codes array contains all defined status codes
     *
     * Ensures the static array has human-readable descriptions for all
     * HTTP status codes (1xx through 5xx ranges).
     */
    public function testStatusCodesArrayCompleteness(): void {
        $reflection = new \ReflectionClass(HTTP::class);
        $status_codes = $reflection->getProperty('status_codes');
        $status_codes->setAccessible(true);
        $instance = new HTTP();
        $codes = $status_codes->getValue($instance);

        // Test some key codes from each category
        $this->assertArrayHasKey(100, $codes, "Continue should exist");
        $this->assertArrayHasKey(200, $codes, "OK should exist");
        $this->assertArrayHasKey(204, $codes, "No Content should exist");
        $this->assertArrayHasKey(301, $codes, "Moved Permanently should exist");
        $this->assertArrayHasKey(400, $codes, "Bad Request should exist");
        $this->assertArrayHasKey(404, $codes, "Not Found should exist");
        $this->assertArrayHasKey(500, $codes, "Internal Server Error should exist");

        // Verify all entries have non-empty descriptions
        foreach ($codes as $code => $description) {
            $this->assertIsInt($code);
            $this->assertIsString($description);
            $this->assertNotEmpty($description, "Status code $code has empty description");
        }
    }

    /**
     * Tests that newly added status codes from MDN are present
     *
     * Validates that status codes added during MDN validation are
     * properly included in the status_codes array.
     */
    public function testNewStatusCodesFromMdn(): void {
        $reflection = new \ReflectionClass(HTTP::class);
        $status_codes = $reflection->getProperty('status_codes');
        $status_codes->setAccessible(true);
        $instance = new HTTP();
        $codes = $status_codes->getValue($instance);

        // Test some of the 23 codes added from MDN
        $this->assertArrayHasKey(101, $codes, "Switching Protocols");
        $this->assertArrayHasKey(103, $codes, "Early Hints");
        $this->assertArrayHasKey(207, $codes, "Multi-Status");
        $this->assertArrayHasKey(308, $codes, "Permanent Redirect");
        $this->assertArrayHasKey(418, $codes, "I'm a teapot");
        $this->assertArrayHasKey(429, $codes, "Too Many Requests");
        $this->assertArrayHasKey(451, $codes, "Unavailable For Legal Reasons");
        $this->assertArrayHasKey(511, $codes, "Network Authentication Required");
    }

    /**
     * Tests content type constants are properly defined
     *
     * Verifies that all standard MIME type constants exist with
     * correct values.
     */
    public function testContentTypeConstantsExist(): void {
        $this->assertEquals("text/html", HTTP::CONTENT_TYPE_HTML);
        $this->assertEquals("text/xml", HTTP::CONTENT_TYPE_XML);
        $this->assertEquals("application/json", HTTP::CONTENT_TYPE_JSON);
        $this->assertEquals("text/css", HTTP::CONTENT_TYPE_CSS);
        $this->assertEquals("application/x-javascript", HTTP::CONTENT_TYPE_JAVASCRIPT);
        $this->assertEquals("text/plain", HTTP::CONTENT_TYPE_PLAIN);
    }

    /**
     * Tests that content_types array contains all MIME types
     *
     * Ensures the static array has entries for all content type
     * constants defined by the class.
     */
    public function testContentTypesArrayCompleteness(): void {
        $reflection = new \ReflectionClass(HTTP::class);
        $content_types = $reflection->getProperty('content_types');
        $content_types->setAccessible(true);
        $instance = new HTTP();
        $types = $content_types->getValue($instance);

        $this->assertArrayHasKey(HTTP::CONTENT_TYPE_HTML, $types);
        $this->assertArrayHasKey(HTTP::CONTENT_TYPE_XML, $types);
        $this->assertArrayHasKey(HTTP::CONTENT_TYPE_JSON, $types);
        $this->assertArrayHasKey(HTTP::CONTENT_TYPE_CSS, $types);
        $this->assertArrayHasKey(HTTP::CONTENT_TYPE_JAVASCRIPT, $types);
        $this->assertArrayHasKey(HTTP::CONTENT_TYPE_PLAIN, $types);

        // Verify all entries have string keys and values
        foreach ($types as $type => $value) {
            $this->assertIsString($type);
            $this->assertIsString($value);
        }
    }

    /**
     * Tests that status code ranges are correct
     *
     * Validates that codes are in proper HTTP ranges (1xx, 2xx, 3xx, 4xx, 5xx).
     */
    public function testStatusCodeRanges(): void {
        $reflection = new \ReflectionClass(HTTP::class);
        $status_codes = $reflection->getProperty('status_codes');
        $status_codes->setAccessible(true);
        $instance = new HTTP();
        $codes = $status_codes->getValue($instance);

        foreach ($codes as $code => $description) {
            $this->assertGreaterThanOrEqual(100, $code);
            $this->assertLessThan(600, $code);
        }
    }
}
