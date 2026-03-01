<?php

namespace PageMill\HTTP\Traits;

/**
 * Singleton pattern trait
 *
 * Provides singleton functionality to any class that uses it.
 * Ensures only one instance of the class exists throughout the application.
 *
 * Usage:
 * ```php
 * class MyClass {
 *     use Singleton;
 * }
 * $instance = MyClass::getInstance();
 * ```
 */
trait Singleton {

    /**
     * Singleton instance storage
     *
     * @var static|null
     */
    protected static $instance = null;

    /**
     * Gets the singleton instance of the class
     *
     * Creates a new instance on first call, then returns the same
     * instance on subsequent calls. Uses late static binding so each
     * class using this trait gets its own singleton instance.
     *
     * @return static The singleton instance of the calling class
     */
    public static function getInstance(): static {
        if (!isset(static::$instance)) {
            static::$instance = new static();
        }
        return static::$instance;
    }

    /**
     * Alias for getInstance() providing shorter syntax
     *
     * @return static The singleton instance of the calling class
     */
    public static function init(): static {
        return static::getInstance();
    }

    /**
     * Resets the singleton instance (for testing only)
     *
     * Clears the static instance, allowing a fresh instance on next
     * getInstance() call. Should only be called in test tearDown().
     *
     * @return void
     */
    public static function resetInstance(): void {
        static::$instance = null;
    }
}
