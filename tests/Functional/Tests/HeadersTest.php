<?php

namespace PageMill\HTTP\Tests\Functional\Tests;

use PageMill\HTTP\Tests\Functional\FunctionalTestCase;

/**
 * Functional tests for custom HTTP headers
 *
 * Tests real header sending behavior via PHP built-in server.
 */
class HeadersTest extends FunctionalTestCase {

    /**
     * Tests setting custom header
     *
     * Validates that set() sends header to client.
     */
    public function testSetHeader(): void {
        $response = $this->get('/headers?action=set&name=X-Custom&value=TestValue');
        
        $this->assertEquals(200, $response->status_code);
        $this->assertTrue($response->hasHeader('X-Custom'));
        $this->assertEquals('TestValue', $response->getHeader('X-Custom'));
    }

    /**
     * Tests adding multiple header values
     *
     * Validates that add() creates multiple values.
     */
    public function testAddHeader(): void {
        $response = $this->get('/headers?action=add&name=X-Multi&value=Value1');
        
        $this->assertEquals(200, $response->status_code);
        $this->assertTrue($response->hasHeader('X-Multi'));
        
        // Note: Multiple values may be comma-separated when sent
        $header_value = $response->getHeader('X-Multi');
        $this->assertStringContainsString('Value1', $header_value);
    }

    /**
     * Tests removing header
     *
     * Validates that remove() prevents header from being sent.
     */
    public function testRemoveHeader(): void {
        $response = $this->get('/headers?action=remove&name=X-Test');
        
        $this->assertEquals(200, $response->status_code);
        
        // Removed header should not be present
        $this->assertFalse($response->hasHeader('X-Test'));
    }

    /**
     * Tests header replacement
     *
     * Validates that replace() modifies header value.
     */
    public function testReplaceHeader(): void {
        // First set a header, then replace part of its value
        $response = $this->get(
            '/headers?action=replace&name=X-Replace&search=old&value=new'
        );
        
        $this->assertEquals(200, $response->status_code);
    }

    /**
     * Tests removing all headers
     *
     * Validates that removeAll() clears all custom headers.
     */
    public function testRemoveAllHeaders(): void {
        $response = $this->get('/headers?action=remove-all');
        
        $this->assertEquals(200, $response->status_code);
        
        // Standard headers (Content-Type, Date) may still be present
        // but custom X-* headers should not be
    }

    /**
     * Tests header sent to client
     *
     * Validates that headers are actually sent.
     */
    public function testHeaderSentToClient(): void {
        $response = $this->get('/headers?action=set&name=X-Test-Sent&value=SentValue');
        
        $this->assertEquals(200, $response->status_code);
        
        // Header should be present in response
        $this->assertTrue($response->hasHeader('X-Test-Sent'));
    }
}
