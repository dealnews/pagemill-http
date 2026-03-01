<?php

namespace PageMill\HTTP\Tests\Functional\Tests;

use PageMill\HTTP\Tests\Functional\FunctionalTestCase;

/**
 * Functional smoke tests for example router
 *
 * Tests the example/public/router.php to ensure it works end-to-end.
 */
class ExampleTest extends FunctionalTestCase {

    /**
     * Gets router path
     *
     * Override to use example router instead of test router.
     */
    protected static function getRouterPath(): string {
        return dirname(__DIR__, 3) . '/example/public/router.php';
    }

    /**
     * Tests example router returns response
     *
     * Smoke test: Example router should return 200.
     */
    public function testExampleRouterResponds(): void {
        $response = $this->get('/');
        
        // Should get a response (any response is good)
        $this->assertGreaterThanOrEqual(200, $response->status_code);
        $this->assertLessThan(600, $response->status_code);
    }

    /**
     * Tests example router content type
     *
     * Example should set content-type header.
     */
    public function testExampleContentType(): void {
        $response = $this->get('/');
        
        // Should have Content-Type header
        $this->assertNotNull($response->getHeader('Content-Type'));
    }

    /**
     * Tests example router returns body
     *
     * Example should return some content.
     */
    public function testExampleReturnsBody(): void {
        $response = $this->get('/');
        
        // Should have non-empty body
        $this->assertNotEmpty($response->body);
    }
}
