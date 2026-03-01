<?php

namespace PageMill\HTTP\Tests\Unit\Response;

use PageMill\HTTP\Response\Headers;
use PageMill\HTTP\Tests\Helpers\TestHeaderSender;
use PHPUnit\Framework\TestCase;

/**
 * Tests for Headers class
 *
 * Validates header queue management, manipulation, and sending.
 * Uses TestHeaderSender to avoid actual header() calls during tests.
 */
class HeadersTest extends TestCase {

    protected Headers $headers;
    protected TestHeaderSender $sender;

    /**
     * Sets up clean test environment before each test
     */
    protected function setUp(): void {
        parent::setUp();
        Headers::resetInstance();
        $this->sender = new TestHeaderSender();
        // Pass null callback to skip registration, and our test sender
        $this->headers = new Headers(null, $this->sender);
    }

    /**
     * Tests setting a basic header
     *
     * Validates that set() adds a header to the queue.
     */
    public function testSetBasicHeader(): void {
        $this->headers->set("Content-Type", "application/json");
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertArrayHasKey("Content-Type", $headers);
        $this->assertEquals(["application/json"], $headers["Content-Type"]);
    }

    /**
     * Tests adding multiple headers with same name
     *
     * Validates that add() allows multiple values for the same
     * header name.
     */
    public function testAddMultipleHeaders(): void {
        $this->headers->add("Vary", "Accept-Encoding");
        $this->headers->add("Vary", "User-Agent");
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertArrayHasKey("Vary", $headers);
        $this->assertCount(2, $headers["Vary"]);
        $this->assertEquals("Accept-Encoding", $headers["Vary"][0]);
        $this->assertEquals("User-Agent", $headers["Vary"][1]);
    }

    /**
     * Tests that set replaces previous headers with same name
     *
     * Edge Case: set() should replace all previous values.
     */
    public function testSetReplacesHeaders(): void {
        $this->headers->set("Content-Type", "text/html");
        $this->headers->set("Content-Type", "application/json");
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertCount(1, $headers["Content-Type"]);
        $this->assertEquals("application/json", $headers["Content-Type"][0]);
    }

    /**
     * Tests replace method for updating existing header value
     *
     * Validates that replace() finds and updates a specific value
     * within a header's value array.
     */
    public function testReplaceExistingHeaderValue(): void {
        $this->headers->add("Vary", "Accept-Encoding");
        $this->headers->add("Vary", "User-Agent");
        
        $this->headers->replace("Vary", "User-Agent", "Cookie");
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertCount(2, $headers["Vary"]);
        $this->assertEquals("Accept-Encoding", $headers["Vary"][0]);
        $this->assertEquals("Cookie", $headers["Vary"][1]);
    }

    /**
     * Tests that replace adds value if old value not found
     *
     * Edge Case: replace() should append when old_value doesn't exist.
     */
    public function testReplaceAddsIfOldValueNotFound(): void {
        $this->headers->set("Vary", "Accept-Encoding");
        
        $this->headers->replace("Vary", "User-Agent", "Cookie");
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertCount(2, $headers["Vary"]);
        $this->assertEquals("Accept-Encoding", $headers["Vary"][0]);
        $this->assertEquals("Cookie", $headers["Vary"][1]);
    }

    /**
     * Tests removing a specific header by name
     *
     * Validates that remove() with just name deletes the entire header.
     */
    public function testRemoveEntireHeader(): void {
        $this->headers->set("Content-Type", "application/json");
        $this->headers->set("Cache-Control", "no-cache");
        $this->headers->set("X-Custom", "value");
        
        $this->headers->remove("Cache-Control", null);
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertCount(2, $headers);
        $this->assertArrayHasKey("Content-Type", $headers);
        $this->assertArrayHasKey("X-Custom", $headers);
        $this->assertArrayNotHasKey("Cache-Control", $headers);
    }

    /**
     * Tests removing a specific value from a header
     *
     * Validates that remove() with both name and value removes
     * only that specific value, leaving other values intact.
     */
    public function testRemoveSpecificHeaderValue(): void {
        $this->headers->add("Vary", "Accept-Encoding");
        $this->headers->add("Vary", "User-Agent");
        $this->headers->add("Vary", "Cookie");
        
        $this->headers->remove("Vary", "User-Agent");
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertCount(2, $headers["Vary"]);
        $this->assertEquals("Accept-Encoding", $headers["Vary"][0]);
        $this->assertEquals("Cookie", $headers["Vary"][1]);
    }

    /**
     * Tests removing non-existent header
     *
     * Edge Case: Removing a header that doesn't exist should
     * not cause an error.
     */
    public function testRemoveNonExistentHeader(): void {
        $this->headers->set("Content-Type", "application/json");
        
        $this->headers->remove("X-Nonexistent", null);
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertCount(1, $headers);
        $this->assertArrayHasKey("Content-Type", $headers);
    }

    /**
     * Tests removing all headers at once
     *
     * Validates that removeAll() clears the entire header queue.
     */
    public function testRemoveAllHeaders(): void {
        $this->headers->set("Content-Type", "application/json");
        $this->headers->set("Cache-Control", "no-cache");
        $this->headers->add("Vary", "Accept-Encoding");
        
        $this->headers->removeAll();
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertEmpty($headers);
    }

    /**
     * Tests formatted header output
     *
     * Validates that getHeaders(false) returns formatted strings.
     */
    public function testFormattedHeaderOutput(): void {
        $this->headers->set("Content-Type", "application/json");
        $this->headers->add("Vary", "Accept-Encoding");
        $this->headers->add("Vary", "User-Agent");
        
        $formatted = $this->headers->getHeaders(false);
        
        $this->assertCount(2, $formatted);
        $this->assertEquals("Content-Type: application/json", $formatted[0]);
        $this->assertEquals("Vary: Accept-Encoding,User-Agent", $formatted[1]);
    }

    /**
     * Tests sending headers through callback
     *
     * Validates that sendCallback() pushes headers to the
     * HeaderSender implementation.
     */
    public function testSendCallbackSendsHeaders(): void {
        $this->headers->set("Content-Type", "application/json");
        $this->headers->set("Cache-Control", "no-cache");
        
        $this->headers->sendCallback();
        
        $sent = $this->sender->getSentHeaders();
        
        $this->assertCount(2, $sent);
        $this->assertEquals("Content-Type: application/json", $sent[0]);
        $this->assertEquals("Cache-Control: no-cache", $sent[1]);
    }

    /**
     * Tests sending multiple values for same header
     *
     * Validates that headers with multiple values get combined
     * with commas as per HTTP spec.
     */
    public function testSendCallbackCombinesMultipleValues(): void {
        $this->headers->add("Vary", "Accept-Encoding");
        $this->headers->add("Vary", "User-Agent");
        
        $this->headers->sendCallback();
        
        $sent = $this->sender->getSentHeaders();
        
        // Headers with multiple values are combined with commas
        $this->assertCount(1, $sent);
        $this->assertEquals("Vary: Accept-Encoding,User-Agent", $sent[0]);
    }

    /**
     * Tests header name-value formatting
     *
     * Validates that headers are sent in proper "Name: value" format.
     */
    public function testHeaderFormatting(): void {
        $this->headers->set("X-Custom-Header", "custom-value");
        
        $this->headers->sendCallback();
        
        $sent = $this->sender->getSentHeaders();
        
        $this->assertEquals("X-Custom-Header: custom-value", $sent[0]);
    }

    /**
     * Tests that empty header queue sends nothing
     *
     * Edge Case: sendCallback() with no headers should not
     * cause errors or send anything.
     */
    public function testSendCallbackWithEmptyQueue(): void {
        $this->headers->sendCallback();
        
        $sent = $this->sender->getSentHeaders();
        
        $this->assertEmpty($sent);
    }

    /**
     * Tests header values with special characters
     *
     * Edge Case: Header values containing colons, quotes, etc.
     * should be preserved as-is.
     */
    public function testHeadersWithSpecialCharacters(): void {
        $this->headers->set("Link", '<https://example.com>; rel="canonical"');
        $this->headers->set("X-Custom", "value:with:colons");
        
        $this->headers->sendCallback();
        
        $sent = $this->sender->getSentHeaders();
        
        $this->assertEquals('Link: <https://example.com>; rel="canonical"', $sent[0]);
        $this->assertEquals("X-Custom: value:with:colons", $sent[1]);
    }

    /**
     * Tests that disallowed headers trigger error
     *
     * Edge Case: Set-Cookie must use setcookie() function,
     * not the Headers class. The validate() method uses trigger_error().
     */
    public function testDisallowedHeadersTriggersError(): void {
        // The validate() method triggers E_USER_ERROR which PHPUnit converts
        // We just verify that attempting to set Set-Cookie is caught
        $error_triggered = false;
        
        set_error_handler(function($errno, $errstr) use (&$error_triggered) {
            if (strpos($errstr, 'Set-Cookie') !== false) {
                $error_triggered = true;
            }
            return true; // Suppress the error
        });
        
        $this->headers->set("Set-Cookie", "session=abc123");
        
        restore_error_handler();
        
        $this->assertTrue($error_triggered, "Set-Cookie should trigger error");
    }

    /**
     * Tests that getHeaders with raw=true returns internal structure
     *
     * Validates structure of returned headers array.
     */
    public function testGetHeadersReturnsCorrectStructure(): void {
        $this->headers->set("Content-Type", "application/json");
        $this->headers->add("Vary", "Accept-Encoding");
        $this->headers->add("Vary", "User-Agent");
        
        $headers = $this->headers->getHeaders(true);
        
        $this->assertIsArray($headers);
        $this->assertArrayHasKey("Content-Type", $headers);
        $this->assertArrayHasKey("Vary", $headers);
        $this->assertIsArray($headers["Content-Type"]);
        $this->assertIsArray($headers["Vary"]);
    }
}
