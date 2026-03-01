<?php

namespace PageMill\HTTP\Response\Header;

/**
 * Header callback stack manager
 *
 * PHP's header_register_callback() only preserves the LAST registered callback,
 * overwriting any previous ones. This class works around that limitation by
 * maintaining a stack of callbacks and registering itself as the single callback
 * that then executes all registered callbacks in order.
 *
 * Usage:
 * ```php
 * use PageMill\HTTP\Response\Header\Callback;
 *
 * // Multiple callbacks can be registered
 * Callback::register([$session_handler, "setCookie"]);
 * Callback::register([$headers, "sendCallback"]);
 * // Both will execute when PHP sends headers
 * ```
 */
class Callback {

    /**
     * Stack of registered callbacks
     *
     * @var array<callable>
     */
    protected static array $callbacks = [];

    /**
     * Flag tracking whether header_register_callback has been called
     *
     * @var bool
     */
    protected static bool $registered = false;

    /**
     * Registers a callback to execute when headers are sent
     *
     * Callbacks are executed in the order they're registered. Only validates
     * that the callback is callable; invalid callbacks are silently ignored.
     *
     * @param callable $callback Function/method to call when headers are sent
     *
     * @return void
     */
    public static function register(callable $callback): void {
        if (is_callable($callback)) {
            self::$callbacks[] = $callback;
            if (!self::$registered) {
                // Only register if function exists (not available in all SAPIs)
                if (function_exists('header_register_callback')) {
                    header_register_callback([__CLASS__, "headerCallback"]);
                }
                self::$registered = true;
            }
        }
    }

    /**
     * Executes all registered callbacks
     *
     * Called automatically by PHP when headers are about to be sent.
     * Do not call this method directly.
     *
     * @return void
     */
    public static function headerCallback(): void {
        foreach (self::$callbacks as $callback) {
            $callback();
        }
    }

    /**
     * Resets callback state (for testing only)
     *
     * Clears all registered callbacks and reset flag. Should only be
     * called in test tearDown() methods.
     *
     * @return void
     */
    public static function reset(): void {
        self::$callbacks = [];
        self::$registered = false;
    }
}
