# AGENTS.md - AI Assistant Guide

This file provides context for AI coding assistants (Claude, ChatGPT, Cursor, Windsurf, etc.) working on this codebase. It's AI-agnostic and focused on project-specific knowledge.

---

## Project Overview

**pagemill-http** is a lightweight PHP library for handling HTTP requests and responses. It provides a clean, class-based API for:

- **Request parsing** - Extract headers from `$_SERVER` or Apache
- **Response building** - Set status codes, headers, redirects, CORS, caching
- **Header management** - Queue and send HTTP headers via callbacks
- **Error handling** - Load error document templates (HTML, JSON, XML)

**Key Use Cases**:
- REST API endpoints
- Web application routers
- Header-based access control
- Cache header management
- CORS configuration

**Not a Framework**: This is a focused HTTP library, not a full web framework. It handles the HTTP layer cleanly and gets out of your way.

---

## Architecture & Design

### Component Structure

```
src/
├── HTTP.php                   # Constants (status codes, content types)
├── Request.php                # Parse incoming request headers
├── Response.php               # Build HTTP responses (main class)
├── Response/
│   ├── Headers.php           # Header queue & sending
│   └── Header/
│       └── Callback.php      # Register header_register_callback
└── Traits/
    └── Singleton.php         # Singleton pattern implementation
```

### Data Flow

1. **Request Parsing**: `Request->headers()` → parses `$_SERVER` → returns normalized headers
2. **Response Building**: `Response->status()`, `cache()`, `contentType()`, etc. → queue operations
3. **Header Queue**: Operations call `Headers->set/add/remove()` → headers stored in array
4. **Header Sending**: `Callback->sendCallback()` → `header_register_callback()` → sends queued headers

### Key Patterns

**Singleton by Default**: `Response::init()` returns singleton instance for convenience. Tests bypass this by constructing directly.

**Deferred Header Sending**: Headers are queued, not sent immediately. They're flushed via `header_register_callback()` before output starts. This allows header manipulation up until the last moment.

**Dependency Injection for Testability**: All global function calls (header(), http_response_code(), ini_set(), etc.) are abstracted via interfaces (ResponseEnvironment, HeaderSender). Production uses real PHP functions, tests use mocks.

**Case-Insensitive Headers**: HTTP headers are case-insensitive. The Headers class stores them with original case but lookups normalize to lowercase.

---

## Coding Standards

This project follows **DealNews PHP conventions**. Key differences from PSR-12:

### Bracing (1TBS - One True Brace Style)

```php
// ✓ Correct - opening brace on same line
public function doSomething() {
    if ($condition) {
        return true;
    }
}

// ✓ Correct - multi-line conditionals get brace on next line
if (
    $really_long_condition &&
    $another_long_condition &&
    $more_conditions
) {
    doSomething();
}

// ✗ Wrong - K&R style not allowed
public function doSomething()
{
    // ...
}
```

### Variables & Properties

```php
// ✓ Correct - snake_case
$user_name = "Alice";
protected int $max_retries = 3;

// ✗ Wrong - camelCase
$userName = "Alice";
protected int $maxRetries = 3;
```

### Visibility

- **Prefer `protected`** over `private` unless there's a strong reason
- Allows subclass extension without breaking encapsulation

### Return Types

```php
// ✓ Correct - single return point (except early validation)
public function calculate(int $value): bool {
    $result = false;
    
    if ($value < 0) {
        return false; // Early validation OK
    }
    
    // ... lots of logic ...
    if ($some_condition) {
        $result = true;
    }
    
    return $result;
}

// ✗ Wrong - multiple returns scattered throughout
public function calculate(int $value): bool {
    if ($value > 100) { return true; }
    // ... 50 lines ...
    if ($other_thing) { return true; }
    // ... 50 more lines ...
    return false;
}
```

### PHPDoc

Every class, method, and property should have complete PHPDoc blocks:

```php
/**
 * Manages HTTP response headers
 *
 * Headers are queued and sent via callback before output starts.
 * This allows header manipulation throughout request processing.
 */
class Headers {
    
    /**
     * Queued headers
     *
     * @var array<string, array<string>>
     */
    protected array $headers = [];
    
    /**
     * Sets header value, replacing existing values
     *
     * @param string $name  Header name (case-insensitive)
     * @param string $value Header value
     *
     * @return void
     */
    public function set(string $name, string $value): void {
        // ...
    }
}
```

### Arrays

```php
// ✓ Correct - short syntax, trailing comma, aligned
$config = [
    "timeout"     => 30,
    "max_retries" => 3,
    "debug"       => false,
];

// ✗ Wrong - array() syntax
$config = array("timeout" => 30);
```

---

## Build & Test

### Run Tests

```bash
# All tests (unit + functional)
./vendor/bin/phpunit

# With coverage report
./vendor/bin/phpunit --coverage-text

# Unit tests only
./vendor/bin/phpunit tests/Unit

# Functional tests only (requires PHP 8.0+)
./vendor/bin/phpunit tests/Functional

# Single test class
./vendor/bin/phpunit tests/Unit/ResponseTest.php

# Single test method
./vendor/bin/phpunit --filter testStatus200
```

### Validate Syntax

```bash
# Check all PHP files
find src tests -name "*.php" -exec php -l {} \;
```

### Run Example

```bash
# Start PHP built-in server
php -S 127.0.0.1:8000 -t example/public

# Visit http://127.0.0.1:8000/
```

---

## Common Patterns

### Creating a Response

```php
use PageMill\HTTP\Response;
use PageMill\HTTP\HTTP;

// Get singleton instance
$response = Response::init();

// Set status code
$response->status(HTTP::STATUS_OK);

// Set content type
$response->contentType(HTTP::CONTENT_TYPE_JSON);

// Set cache headers
$response->cache(3600); // 1 hour TTL

// Custom headers via Headers object
$response->headers->set("X-API-Version", "1.0");

// Output JSON
echo json_encode(["status" => "success"]);
```

### Parsing Requests

```php
use PageMill\HTTP\Request;

$request = new Request();

// Get all headers (normalized)
$headers = $request->headers();

// Get specific header (case-insensitive)
$auth = $request->header("Authorization");
$content = $request->header("Content-Type");
```

### CORS Setup

```php
$response = Response::init();

// Configure allowed origins
$allowed_origins = ["example.com", "api.example.com"];

// Check and set CORS headers
if ($response->accessAllowed($allowed_origins)) {
    $response->accessControl($allowed_origins);
} else {
    $response->error(HTTP::STATUS_FORBIDDEN);
}
```

### Error Documents

```php
// Will load template from configured path
// Templates support {{STATUS}}, {{MESSAGE}} placeholders
$response->error(
    HTTP::STATUS_NOT_FOUND,
    "Resource not found"
);
```

### Redirects

```php
// 302 temporary redirect (default)
$response->redirect("https://example.com");

// 301 permanent redirect
$response->redirect("https://example.com", HTTP::STATUS_MOVED_PERMANENTLY);
```

---

## Testing Strategy

### Two-Tier Approach

**Unit Tests** (`tests/Unit/`):
- Mock all external dependencies (headers, output buffers, $_SERVER)
- Test business logic in isolation
- Fast, no network/filesystem I/O
- 81 tests, 610 assertions

**Functional Tests** (`tests/Functional/`):
- Use PHP built-in web server
- Make real HTTP requests with curl
- Test actual header() calls and output behavior
- Validate end-to-end workflows
- 44 tests, 113 assertions

### Test Structure

```
tests/
├── bootstrap.php              # Autoloader setup
├── Helpers/                   # Test mocks & interfaces
│   ├── ResponseEnvironment.php    # Abstract PHP env (ini, headers, etc.)
│   ├── TestEnvironment.php        # Mock implementation
│   ├── HeaderSender.php           # Abstract header() function
│   └── TestHeaderSender.php       # Mock implementation
├── Unit/                      # Isolated unit tests
│   ├── HTTPTest.php
│   ├── RequestTest.php
│   ├── ResponseTest.php
│   └── ...
└── Functional/                # End-to-end tests
    ├── FunctionalTestCase.php     # Base class (server mgmt)
    ├── HttpResponse.php           # Response value object
    ├── Server/
    │   ├── router.php             # Test request router
    │   ├── endpoints/             # Test endpoints
    │   └── templates/             # Error templates
    └── Tests/
        ├── StatusTest.php
        ├── RedirectTest.php
        └── ...
```

### Writing Unit Tests

```php
use PageMill\HTTP\Tests\Helpers\TestEnvironment;
use PageMill\HTTP\Tests\Helpers\TestHeaderSender;

class MyTest extends \PHPUnit\Framework\TestCase {
    
    protected function setUp(): void {
        // Create mocks
        $this->env = new TestEnvironment();
        $this->sender = new TestHeaderSender();
        
        // Inject into class under test
        $this->response = new Response($this->env, $this->sender);
    }
    
    public function testSomething(): void {
        // Set up mock state
        $this->env->setResponseCode(200);
        
        // Exercise code
        $this->response->status(200);
        
        // Assert expectations
        $this->assertEquals(200, $this->env->getResponseCode());
    }
}
```

### Writing Functional Tests

```php
use PageMill\HTTP\Tests\Functional\FunctionalTestCase;

class MyEndpointTest extends FunctionalTestCase {
    
    public function testEndpoint(): void {
        // Make real HTTP request
        $response = $this->get('/my-endpoint?param=value');
        
        // Assert on real response
        $this->assertEquals(200, $response->status_code);
        $this->assertEquals('application/json', 
            $response->getHeader('Content-Type'));
        
        // Parse JSON body
        $data = $response->json();
        $this->assertEquals('success', $data['status']);
    }
}
```

---

## Gotchas & Edge Cases

### 1. Singleton vs Direct Construction

```php
// ✓ Production - singleton is fine
$response = Response::init();

// ✓ Tests - bypass singleton for isolation
$response = new Response($test_env, $test_sender);

// Reset singleton between tests if needed
Response::resetInstance();
```

### 2. Headers Must Be Sent Before Output

```php
// ✗ Wrong - headers already sent
echo "Hello";
$response->status(404); // Too late!

// ✓ Correct - headers first
$response->status(404);
$response->headers->set("X-Custom", "value");
echo "Not found";
```

### 3. SAPI Limitations

`header_register_callback()` doesn't exist in CLI SAPI. The Callback class has a guard:

```php
if (function_exists('header_register_callback')) {
    header_register_callback([$this, 'headerCallback']);
}
```

This means functional tests (which use PHP built-in server) will register callbacks, but unit tests (CLI) won't. Design tests accordingly.

### 4. Case-Insensitive Header Lookups

```php
$request->header("Content-Type");  // Works
$request->header("content-type");  // Also works
$request->header("CONTENT-TYPE");  // Also works
```

Internally, header names are lowercased for lookups but stored with original casing.

### 5. Static Variables in Request (Fixed!)

**Historical Bug**: Request class originally used `static $headers` which leaked state between instances. This was fixed by converting to instance properties (`$this->headers`).

If you see weird test failures where headers from one test appear in another, check for static variables.

---

## Making Changes

### Workflow

1. **Understand the Request**: Read existing code and tests first
2. **Write Tests First**: TDD approach preferred
   - Unit test for logic changes
   - Functional test if behavior affects real HTTP
3. **Make Minimal Changes**: Surgical edits, don't refactor unrelated code
4. **Update PHPDoc**: Keep documentation in sync
5. **Run Tests**: Ensure all 125 tests pass
6. **Check Coverage**: Maintain or improve 83%+ coverage

### Adding a New Method

```php
// 1. Add to Response class with full PHPDoc
/**
 * Sets custom timeout header
 *
 * @param int $seconds Timeout in seconds
 *
 * @return void
 */
public function timeout(int $seconds): void {
    $this->headers->set("X-Timeout", (string)$seconds);
}

// 2. Write unit test
public function testTimeoutSetsHeader(): void {
    $this->response->timeout(30);
    
    $headers = $this->sender->getSentHeaders();
    $this->assertArrayHasKey("X-Timeout", $headers);
    $this->assertEquals("30", $headers["X-Timeout"]);
}

// 3. Write functional test if needed
public function testTimeoutHeaderSent(): void {
    $response = $this->get('/endpoint?timeout=30');
    $this->assertEquals("30", $response->getHeader("X-Timeout"));
}
```

### Adding a New HTTP Status Code

```php
// 1. Add constant to HTTP class (alphabetically sorted)
const STATUS_IM_A_TEAPOT = 418;

// 2. Add to status_codes array with description
418 => "I'm a teapot",

// 3. Add test
public function testStatus418IsTeapot(): void {
    $this->assertEquals(418, HTTP::STATUS_IM_A_TEAPOT);
    $this->assertEquals("I'm a teapot", HTTP::$status_codes[418]);
}
```

### Refactoring for Testability

If you need to add a feature that calls global functions:

```php
// ✗ Wrong - hard to test
public function myFeature(): void {
    $value = ini_get('some_setting');
    // ...
}

// ✓ Correct - inject dependency
public function myFeature(): void {
    $value = $this->env->getIni('some_setting');
    // ...
}
```

The `ResponseEnvironment` interface already covers most PHP functions. Add new methods there if needed.

---

## Quick Reference

### File Organization
- **src/**: Production code
- **tests/Unit/**: Isolated unit tests with mocks
- **tests/Functional/**: End-to-end HTTP tests
- **tests/Helpers/**: Test doubles and mocks
- **example/**: Example usage

### Key Classes
- **HTTP**: Constants only (status codes, content types)
- **Request**: Parse incoming headers from $_SERVER
- **Response**: Main API for building responses
- **Headers**: Queue and send HTTP headers
- **Callback**: Register header_register_callback()
- **Singleton**: Trait for singleton pattern

### Test Commands
```bash
./vendor/bin/phpunit                    # All tests
./vendor/bin/phpunit --coverage-text    # With coverage
./vendor/bin/phpunit tests/Unit         # Unit only
./vendor/bin/phpunit tests/Functional   # Functional only
```

### Code Style Checklist
- [ ] Use protected by default
- [ ] snake_case for variables/properties
- [ ] 1TBS bracing (opening brace same line)
- [ ] Complete PHPDoc blocks
- [ ] Single return point (except early validation)
- [ ] Type hints on all parameters/returns
- [ ] Array short syntax `[]` with trailing commas

---

## Questions?

Check existing tests for examples. The test suite has 125 tests covering nearly every code path - it's a great reference for how things work.

**Coverage**: 83.46% (227/272 lines)
- Request: 97.37%
- Headers: 95.12%
- Callback: 100%
- Singleton: 100%
- Response: 76.40%

Good luck! 🚀
