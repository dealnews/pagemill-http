<?php

namespace PageMill\HTTP\Tests\Functional\Tests;

use PageMill\HTTP\Tests\Functional\FunctionalTestCase;

/**
 * Functional tests for CORS (Cross-Origin Resource Sharing)
 *
 * Tests real CORS behavior with Origin headers via PHP built-in server.
 */
class CorsTest extends FunctionalTestCase {

    /**
     * Tests CORS with allowed origin
     *
     * Validates that valid origin gets CORS headers.
     */
    public function testCorsAllowedOrigin(): void {
        $response = $this->get(
            '/cors?allowed=example.com',
            ['Origin' => 'https://example.com']
        );
        
        $this->assertEquals(200, $response->status_code);
        
        // Check CORS headers are present
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Origin'));
        $this->assertEquals(
            'https://example.com',
            $response->getHeader('Access-Control-Allow-Origin')
        );
        
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Credentials'));
        $this->assertEquals('true', $response->getHeader('Access-Control-Allow-Credentials'));
        
        // Check response indicates success
        $json = $response->json();
        $this->assertTrue($json['cors_allowed']);
    }

    /**
     * Tests CORS with disallowed origin
     *
     * Validates that invalid origin is rejected.
     */
    public function testCorsRejectedOrigin(): void {
        $response = $this->get(
            '/cors?allowed=example.com',
            ['Origin' => 'https://evil.com']
        );
        
        $this->assertEquals(200, $response->status_code);
        
        // Access-Control headers should NOT be present
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Origin'));
        
        // Check response indicates rejection
        $json = $response->json();
        $this->assertFalse($json['cors_allowed']);
    }

    /**
     * Tests CORS preflight OPTIONS request
     *
     * Validates that OPTIONS request returns 204 and CORS headers.
     */
    public function testCorsPreflight(): void {
        $response = $this->options(
            '/cors?allowed=example.com',
            ['Origin' => 'https://example.com']
        );
        
        // Preflight should return 204 No Content
        $this->assertEquals(204, $response->status_code);
        
        // Should have CORS headers
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Origin'));
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Methods'));
    }

    /**
     * Tests CORS Vary header
     *
     * Validates that Vary: Origin header is always sent.
     */
    public function testCorsVaryHeader(): void {
        $response = $this->get(
            '/cors?allowed=example.com',
            ['Origin' => 'https://example.com']
        );
        
        $this->assertTrue($response->hasHeader('Vary'));
        $this->assertStringContainsString('Origin', $response->getHeader('Vary'));
    }

    /**
     * Tests CORS with subdomain
     *
     * Validates that subdomain matching works.
     */
    public function testCorsSubdomain(): void {
        $response = $this->get(
            '/cors?allowed=example.com',
            ['Origin' => 'https://www.example.com']
        );
        
        $this->assertEquals(200, $response->status_code);
        
        // Subdomain should match
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Origin'));
        
        $json = $response->json();
        $this->assertTrue($json['cors_allowed']);
    }

    /**
     * Tests CORS with no Origin header
     *
     * Edge Case: Request without Origin header.
     */
    public function testCorsNoOrigin(): void {
        $response = $this->get('/cors?allowed=example.com');
        
        $this->assertEquals(200, $response->status_code);
        
        // No Origin means no CORS check needed
        $json = $response->json();
        $this->assertFalse($json['cors_allowed']);
        $this->assertNull($json['origin']);
    }

    /**
     * Tests CORS with multiple allowed origins
     *
     * Validates that comma-separated allowed list works.
     */
    public function testCorsMultipleAllowedOrigins(): void {
        $response = $this->get(
            '/cors?allowed=example.com,test.com',
            ['Origin' => 'https://test.com']
        );
        
        $this->assertEquals(200, $response->status_code);
        
        $json = $response->json();
        $this->assertTrue($json['cors_allowed']);
        $this->assertEquals('https://test.com', $json['origin']);
    }
}
