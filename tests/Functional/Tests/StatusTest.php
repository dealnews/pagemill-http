<?php

namespace PageMill\HTTP\Tests\Functional\Tests;

use PageMill\HTTP\Tests\Functional\FunctionalTestCase;

/**
 * Functional tests for HTTP status codes
 *
 * Tests real status code behavior via PHP built-in server.
 */
class StatusTest extends FunctionalTestCase {

    /**
     * Tests 200 OK status code
     *
     * Validates that 200 status is sent correctly.
     */
    public function testStatus200(): void {
        $response = $this->get('/status?code=200');
        
        $this->assertEquals(200, $response->status_code);
        $this->assertStringContainsString('application/json', $response->getHeader('Content-Type'));
        
        $json = $response->json();
        $this->assertEquals(200, $json['status']);
        $this->assertEquals('OK', $json['message']);
    }

    /**
     * Tests 404 Not Found status code
     *
     * Validates that 404 status is sent correctly.
     */
    public function testStatus404(): void {
        $response = $this->get('/status?code=404');
        
        $this->assertEquals(404, $response->status_code);
        
        $json = $response->json();
        $this->assertEquals(404, $json['status']);
        $this->assertEquals('Not Found', $json['message']);
    }

    /**
     * Tests 500 Internal Server Error status code
     *
     * Validates that 500 status is sent correctly.
     */
    public function testStatus500(): void {
        $response = $this->get('/status?code=500');
        
        $this->assertEquals(500, $response->status_code);
        
        $json = $response->json();
        $this->assertEquals(500, $json['status']);
        $this->assertEquals('Internal Server Error', $json['message']);
    }

    /**
     * Tests 204 No Content status code
     *
     * Validates that 204 status is sent correctly.
     * Note: 204 has special behavior (no body, disables compression).
     */
    public function testStatus204(): void {
        $response = $this->get('/status?code=204');
        
        $this->assertEquals(204, $response->status_code);
    }

    /**
     * Tests 301 Moved Permanently status code
     *
     * Validates that 301 status is sent correctly.
     */
    public function testStatus301(): void {
        $response = $this->get('/status?code=301');
        
        $this->assertEquals(301, $response->status_code);
        
        $json = $response->json();
        $this->assertEquals(301, $json['status']);
        $this->assertEquals('Moved Permanently', $json['message']);
    }
}
