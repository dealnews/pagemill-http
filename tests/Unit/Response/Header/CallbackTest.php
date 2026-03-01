<?php

namespace PageMill\HTTP\Tests\Unit\Response\Header;

use PageMill\HTTP\Response\Header\Callback;
use PHPUnit\Framework\TestCase;

/**
 * Tests for Callback class
 *
 * Validates header callback registration and management.
 * Note: header_register_callback() doesn't exist in CLI, so we test
 * the guard behavior and other functionality.
 */
class CallbackTest extends TestCase {

    /**
     * Resets callback state before each test
     */
    protected function setUp(): void {
        parent::setUp();
        Callback::reset();
    }

    /**
     * Resets callback state after each test
     */
    protected function tearDown(): void {
        Callback::reset();
        parent::tearDown();
    }

    /**
     * Tests that register stores callback when function doesn't exist
     *
     * When header_register_callback() doesn't exist (CLI), register()
     * should store the callback for future execution without error.
     */
    public function testRegisterStoresCallbackWhenFunctionMissing(): void {
        // In CLI, header_register_callback doesn't exist
        if (!function_exists('header_register_callback')) {
            $callback = function() { echo "test"; };
            
            // Should not throw exception
            Callback::register($callback);
            
            $this->assertTrue(true, "Register completed without error");
        } else {
            $this->markTestSkipped("header_register_callback exists - production environment");
        }
    }

    /**
     * Tests that headerCallback invokes all registered callbacks
     *
     * Validates that callbacks are executed in order when
     * headerCallback() is called.
     */
    public function testHeaderCallbackInvokesAllCallbacks(): void {
        $called = [];
        
        $callback1 = function() use (&$called) { $called[] = 1; };
        $callback2 = function() use (&$called) { $called[] = 2; };
        $callback3 = function() use (&$called) { $called[] = 3; };
        
        Callback::register($callback1);
        Callback::register($callback2);
        Callback::register($callback3);
        
        Callback::headerCallback();
        
        $this->assertEquals([1, 2, 3], $called);
    }

    /**
     * Tests that multiple register calls accumulate callbacks
     *
     * Ensures callbacks are added to the queue rather than
     * replacing previous callbacks.
     */
    public function testMultipleRegisterCallsAccumulate(): void {
        $count = 0;
        
        Callback::register(function() use (&$count) { $count++; });
        Callback::register(function() use (&$count) { $count++; });
        Callback::register(function() use (&$count) { $count++; });
        
        Callback::headerCallback();
        
        $this->assertEquals(3, $count);
    }

    /**
     * Tests that reset clears all callbacks
     *
     * Validates that reset() removes all registered callbacks
     * from the queue (for test cleanup).
     */
    public function testResetClearsCallbacks(): void {
        $called = false;
        
        Callback::register(function() use (&$called) { $called = true; });
        
        Callback::reset();
        
        Callback::headerCallback();
        
        $this->assertFalse($called, "Callback should not execute after reset");
    }

    /**
     * Tests that callbacks can be registered and executed empty
     *
     * Edge Case: Calling headerCallback() with no registered callbacks
     * should not throw an exception.
     */
    public function testHeaderCallbackWithNoCallbacks(): void {
        Callback::reset();
        
        // Should not throw exception
        Callback::headerCallback();
        
        $this->assertTrue(true, "headerCallback works with no callbacks");
    }

    /**
     * Tests that callbacks with parameters work correctly
     *
     * Validates that callback functions receive expected execution
     * context (though headerCallback itself takes no parameters).
     */
    public function testCallbacksCanAccessOuterScope(): void {
        $test_value = "test123";
        $result = null;
        
        Callback::register(function() use ($test_value, &$result) {
            $result = $test_value;
        });
        
        Callback::headerCallback();
        
        $this->assertEquals("test123", $result);
    }

    /**
     * Tests callback isolation between instances
     *
     * Edge Case: Since Callback uses static properties, all callbacks
     * go to the same queue. Multiple reset() calls should work correctly.
     */
    public function testResetIsIdempotent(): void {
        Callback::register(function() {});
        
        Callback::reset();
        Callback::reset();
        Callback::reset();
        
        // Should not throw exception or cause issues
        Callback::headerCallback();
        
        $this->assertTrue(true, "Multiple resets work correctly");
    }

    /**
     * Tests that exceptions in callbacks propagate
     *
     * Edge Case: If one callback throws, execution stops immediately.
     * This documents the expected behavior for error handling.
     */
    public function testExceptionsInCallbacksPropagate(): void {
        $called_after_exception = false;
        
        Callback::register(function() {
            throw new \Exception("Test exception");
        });
        
        Callback::register(function() use (&$called_after_exception) {
            $called_after_exception = true;
        });
        
        try {
            Callback::headerCallback();
            $this->fail("Exception should have been thrown");
        } catch (\Exception $e) {
            $this->assertEquals("Test exception", $e->getMessage());
            // Second callback won't execute because exception stops execution
            $this->assertFalse($called_after_exception);
        }
    }
}
