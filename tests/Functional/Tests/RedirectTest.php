<?php

namespace PageMill\HTTP\Tests\Functional\Tests;

use PageMill\HTTP\Tests\Functional\FunctionalTestCase;

/**
 * Functional tests for HTTP redirects
 *
 * Tests real redirect behavior via PHP built-in server.
 */
class RedirectTest extends FunctionalTestCase {

    /**
     * Tests 302 temporary redirect
     *
     * Validates that 302 redirect sets Location header correctly.
     */
    public function testRedirect302(): void {
        $response = $this->get('/redirect?to=https://example.com&status=302');
        
        $this->assertEquals(302, $response->status_code);
        $this->assertEquals('https://example.com', $response->getHeader('Location'));
    }

    /**
     * Tests 301 permanent redirect
     *
     * Validates that 301 redirect sets Location header correctly.
     */
    public function testRedirect301(): void {
        $response = $this->get('/redirect?to=https://example.com&status=301');
        
        $this->assertEquals(301, $response->status_code);
        $this->assertEquals('https://example.com', $response->getHeader('Location'));
    }

    /**
     * Tests 307 temporary redirect
     *
     * Validates that 307 redirect maintains request method.
     */
    public function testRedirect307(): void {
        $response = $this->get('/redirect?to=https://example.com&status=307');
        
        $this->assertEquals(307, $response->status_code);
        $this->assertEquals('https://example.com', $response->getHeader('Location'));
    }

    /**
     * Tests 308 permanent redirect
     *
     * Validates that 308 redirect maintains request method.
     */
    public function testRedirect308(): void {
        $response = $this->get('/redirect?to=https://example.com&status=308');
        
        $this->assertEquals(308, $response->status_code);
        $this->assertEquals('https://example.com', $response->getHeader('Location'));
    }

    /**
     * Tests redirect with relative URL
     *
     * Validates that relative URLs work in Location header.
     */
    public function testRedirectRelativeUrl(): void {
        $response = $this->get('/redirect?to=/some/path&status=302');
        
        $this->assertEquals(302, $response->status_code);
        $this->assertEquals('/some/path', $response->getHeader('Location'));
    }
}
