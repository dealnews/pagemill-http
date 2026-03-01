<?php

namespace PageMill\HTTP\Tests\Functional\Tests;

use PageMill\HTTP\Tests\Functional\FunctionalTestCase;

/**
 * Functional tests for HTTP cache headers
 *
 * Tests real cache header behavior via PHP built-in server.
 */
class CacheTest extends FunctionalTestCase {

    /**
     * Tests cache headers with positive TTL
     *
     * Validates that cache headers are set correctly.
     */
    public function testCacheWithTtl(): void {
        $response = $this->get('/cache?ttl=3600');
        
        $this->assertEquals(200, $response->status_code);
        $this->assertTrue($response->hasHeader('Cache-Control'));
        $this->assertTrue($response->hasHeader('Expires'));
        $this->assertTrue($response->hasHeader('Last-Modified'));
        
        $cache_control = $response->getHeader('Cache-Control');
        $this->assertStringContainsString('max-age=3600', $cache_control);
    }

    /**
     * Tests no-cache headers
     *
     * Validates that TTL=0 sends no-cache headers.
     */
    public function testCacheDisabled(): void {
        $response = $this->get('/cache?ttl=0');
        
        $this->assertEquals(200, $response->status_code);
        
        $cache_control = $response->getHeader('Cache-Control');
        $this->assertStringContainsString('no-cache', $cache_control);
        $this->assertStringContainsString('no-store', $cache_control);
        
        $this->assertEquals('no-cache', $response->getHeader('Pragma'));
        $this->assertEquals('0', $response->getHeader('Expires'));
    }

    /**
     * Tests cache method doesn't error with last modified
     *
     * Edge Case: Tests that providing last_modified doesn't cause errors.
     */
    public function testCacheWithLastModified(): void {
        $last_modified = time() - 86400; // 1 day ago
        $response = $this->get("/cache?ttl=3600&last_modified={$last_modified}");
        
        // Should return successful response without errors
        $this->assertEquals(200, $response->status_code);
        
        // Should have body content
        $this->assertNotEmpty($response->body);
    }

    /**
     * Tests Expires header calculation
     *
     * Validates that Expires = now + TTL.
     */
    public function testCacheExpiresCalculation(): void {
        $ttl = 7200; // 2 hours
        $before = time() + $ttl;
        
        $response = $this->get("/cache?ttl={$ttl}");
        
        $after = time() + $ttl;
        
        $expires_header = $response->getHeader('Expires');
        $expires_time = strtotime($expires_header);
        
        $this->assertGreaterThanOrEqual($before, $expires_time);
        $this->assertLessThanOrEqual($after, $expires_time);
    }

    /**
     * Tests cache with negative TTL
     *
     * Edge Case: Negative TTL should disable caching.
     */
    public function testCacheWithNegativeTtl(): void {
        $response = $this->get('/cache?ttl=-1');
        
        $this->assertEquals(200, $response->status_code);
        
        $cache_control = $response->getHeader('Cache-Control');
        $this->assertStringContainsString('no-cache', $cache_control);
    }

    /**
     * Tests cache headers are actually sent
     *
     * Validates that all three cache headers present in response.
     */
    public function testCacheHeadersPresent(): void {
        $response = $this->get('/cache?ttl=1800');
        
        $this->assertTrue($response->hasHeader('Cache-Control'));
        $this->assertTrue($response->hasHeader('Expires'));
        $this->assertTrue($response->hasHeader('Last-Modified'));
    }
}
