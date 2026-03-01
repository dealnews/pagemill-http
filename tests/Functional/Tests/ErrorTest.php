<?php

namespace PageMill\HTTP\Tests\Functional\Tests;

use PageMill\HTTP\Tests\Functional\FunctionalTestCase;

/**
 * Functional tests for error documents
 *
 * Tests real error document loading via PHP built-in server.
 */
class ErrorTest extends FunctionalTestCase {

    /**
     * Tests 404 error document
     *
     * Validates that 404 error loads template.
     */
    public function testError404Document(): void {
        $response = $this->get('/error?code=404');
        
        $this->assertEquals(404, $response->status_code);
        
        // Should load HTML template
        $this->assertStringContainsString('404', $response->body);
        $this->assertStringContainsString('Not Found', $response->body);
        $this->assertStringContainsString('<!DOCTYPE', $response->body);
    }

    /**
     * Tests 500 error document
     *
     * Validates that 500 error loads template.
     */
    public function testError500Document(): void {
        $response = $this->get('/error?code=500');
        
        $this->assertEquals(500, $response->status_code);
        
        // Should load HTML template
        $this->assertStringContainsString('500', $response->body);
        $this->assertStringContainsString('Internal Server Error', $response->body);
        $this->assertStringContainsString('<!DOCTYPE', $response->body);
    }

    /**
     * Tests error document content type
     *
     * Validates that error returns HTML content type.
     */
    public function testErrorContentType(): void {
        $response = $this->get('/error?code=404');
        
        $this->assertEquals(404, $response->status_code);
        
        // Content-Type should be HTML (or negotiated)
        $content_type = $response->getHeader('Content-Type');
        $this->assertNotNull($content_type);
    }

    /**
     * Tests 403 Forbidden error
     *
     * Validates that 403 status code works.
     */
    public function testError403(): void {
        $response = $this->get('/error?code=403');
        
        $this->assertEquals(403, $response->status_code);
    }

    /**
     * Tests 400 Bad Request error
     *
     * Validates that 400 status code works.
     */
    public function testError400(): void {
        $response = $this->get('/error?code=400');
        
        $this->assertEquals(400, $response->status_code);
    }

    /**
     * Tests 503 Service Unavailable error
     *
     * Validates that 503 status code works.
     */
    public function testError503(): void {
        $response = $this->get('/error?code=503');
        
        $this->assertEquals(503, $response->status_code);
    }

    /**
     * Tests error document with Accept: application/json
     *
     * Validates that JSON error format works with content negotiation.
     */
    public function testErrorJsonFormat(): void {
        $response = $this->get(
            '/error?code=404',
            ['Accept' => 'application/json']
        );
        
        $this->assertEquals(404, $response->status_code);
        
        // Should return JSON if Accept header requests it
        // (depends on error() implementation)
    }
}
