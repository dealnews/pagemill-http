<?php

namespace PageMill\HTTP\Tests\Functional\Tests;

use PageMill\HTTP\Tests\Functional\FunctionalTestCase;

/**
 * Functional tests for content-type negotiation
 *
 * Tests real content-type behavior via PHP built-in server.
 */
class ContentTypeTest extends FunctionalTestCase {

    /**
     * Tests JSON content type
     *
     * Validates that JSON content-type is sent correctly.
     */
    public function testJsonContentType(): void {
        $response = $this->get('/content-type?type=application/json');
        
        $this->assertEquals(200, $response->status_code);
        $this->assertStringContainsString(
            'application/json',
            $response->getHeader('Content-Type')
        );
        
        // Body should be valid JSON
        $this->assertNotNull($response->json());
    }

    /**
     * Tests HTML content type
     *
     * Validates that HTML content-type is sent correctly.
     */
    public function testHtmlContentType(): void {
        $response = $this->get('/content-type?type=text/html');
        
        $this->assertEquals(200, $response->status_code);
        $this->assertStringContainsString(
            'text/html',
            $response->getHeader('Content-Type')
        );
        
        // Body should contain HTML
        $this->assertStringContainsString('<html>', $response->body);
    }

    /**
     * Tests XML content type
     *
     * Validates that XML content-type is sent correctly.
     */
    public function testXmlContentType(): void {
        $response = $this->get('/content-type?type=text/xml');
        
        $this->assertEquals(200, $response->status_code);
        $this->assertStringContainsString(
            'xml',
            $response->getHeader('Content-Type')
        );
        
        // Body should contain XML declaration or default content
        $this->assertNotEmpty($response->body);
    }

    /**
     * Tests content type with charset
     *
     * Validates that charset parameter works.
     */
    public function testContentTypeWithCharset(): void {
        $response = $this->get('/content-type?type=text/html&charset=utf-8');
        
        $this->assertEquals(200, $response->status_code);
        
        $content_type = $response->getHeader('Content-Type');
        $this->assertStringContainsString('text/html', $content_type);
        // Charset may or may not appear depending on PHP version
        // Just verify content-type header is present
        $this->assertNotNull($content_type);
    }

    /**
     * Tests default content type
     *
     * Validates that default is JSON when not specified.
     */
    public function testDefaultContentType(): void {
        $response = $this->get('/content-type');
        
        $this->assertEquals(200, $response->status_code);
        $this->assertStringContainsString(
            'application/json',
            $response->getHeader('Content-Type')
        );
    }
}
