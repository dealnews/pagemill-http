<?php

namespace PageMill\HTTP\Tests\Functional;

use PHPUnit\Framework\TestCase;

/**
 * Base test case for functional tests using PHP built-in server
 *
 * Manages PHP built-in web server lifecycle and provides HTTP client
 * for making real HTTP requests to test endpoints.
 *
 * Usage:
 * ```php
 * class MyTest extends FunctionalTestCase {
 *     public function testSomething(): void {
 *         $response = $this->get('/endpoint?param=value');
 *         $this->assertEquals(200, $response->status_code);
 *     }
 * }
 * ```
 */
abstract class FunctionalTestCase extends TestCase {

    /**
     * Server port
     *
     * @var int
     */
    protected static int $server_port;

    /**
     * Server process ID
     *
     * @var int|null
     */
    protected static ?int $server_pid = null;

    /**
     * Whether server started successfully
     *
     * @var bool
     */
    protected static bool $server_started = false;

    /**
     * Starts PHP built-in server before any tests run
     *
     * Finds free port, starts server, waits for ready state.
     * Marks tests as skipped if server fails to start.
     *
     * @return void
     */
    public static function setUpBeforeClass(): void {
        parent::setUpBeforeClass();

        try {
            self::$server_port = self::findFreePort();
            self::startServer();
            self::waitForServer();
            self::$server_started = true;
        } catch (\Throwable $e) {
            self::$server_started = false;
            // Tests will be skipped in setUp()
        }
    }

    /**
     * Checks if server is available before each test
     *
     * Skips test if server failed to start.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();

        if (!self::$server_started) {
            $this->markTestSkipped('PHP built-in server not available');
        }
    }

    /**
     * Stops server after all tests complete
     *
     * @return void
     */
    public static function tearDownAfterClass(): void {
        if (self::$server_pid) {
            posix_kill(self::$server_pid, SIGTERM);
        }
        parent::tearDownAfterClass();
    }

    /**
     * Finds an available port for the test server
     *
     * Uses socket binding to find a free port on localhost.
     *
     * @return int Port number
     */
    protected static function findFreePort(): int {
        $sock = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        socket_bind($sock, 'localhost', 0);
        socket_getsockname($sock, $addr, $port);
        socket_close($sock);
        return $port;
    }

    /**
     * Starts PHP built-in web server
     *
     * @return void
     *
     * @throws \RuntimeException If server command fails
     */
    protected static function startServer(): void {
        $router = __DIR__ . '/Server/router.php';
        $docroot = __DIR__ . '/Server';
        
        $cmd = sprintf(
            'php -S localhost:%d -t %s %s > /dev/null 2>&1 & echo $!',
            self::$server_port,
            escapeshellarg($docroot),
            escapeshellarg($router)
        );

        $output = shell_exec($cmd);
        if ($output === null) {
            throw new \RuntimeException('Failed to start PHP server');
        }

        self::$server_pid = (int)trim($output);
        
        if (self::$server_pid <= 0) {
            throw new \RuntimeException('Invalid server PID');
        }
    }

    /**
     * Waits for server to be ready to accept connections
     *
     * Polls server with HEAD requests until it responds or timeout.
     *
     * @param int $timeout_seconds Maximum seconds to wait
     *
     * @return void
     *
     * @throws \RuntimeException If server doesn't respond in time
     */
    protected static function waitForServer(int $timeout_seconds = 5): void {
        $start = time();

        while (time() - $start < $timeout_seconds) {
            $ch = curl_init("http://localhost:" . self::$server_port . "/");
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 1);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            
            curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($http_code > 0) {
                return; // Server is up
            }

            usleep(100000); // 100ms
        }

        throw new \RuntimeException(
            "Server failed to start within {$timeout_seconds} seconds"
        );
    }

    /**
     * Makes GET request to test server
     *
     * @param string               $path    URL path (e.g., "/endpoint?foo=bar")
     * @param array<string,string> $headers Additional headers to send
     *
     * @return HttpResponse Response object with status, headers, body
     */
    protected function get(string $path, array $headers = []): HttpResponse {
        return $this->request('GET', $path, $headers);
    }

    /**
     * Makes POST request to test server
     *
     * @param string               $path    URL path
     * @param string|null          $body    Request body
     * @param array<string,string> $headers Additional headers
     *
     * @return HttpResponse Response object
     */
    protected function post(
        string $path,
        ?string $body = null,
        array $headers = []
    ): HttpResponse {
        return $this->request('POST', $path, $headers, $body);
    }

    /**
     * Makes OPTIONS request to test server
     *
     * Used for CORS preflight testing.
     *
     * @param string               $path    URL path
     * @param array<string,string> $headers Additional headers
     *
     * @return HttpResponse Response object
     */
    protected function options(
        string $path,
        array $headers = []
    ): HttpResponse {
        return $this->request('OPTIONS', $path, $headers);
    }

    /**
     * Makes HTTP request to test server
     *
     * @param string               $method  HTTP method
     * @param string               $path    URL path
     * @param array<string,string> $headers Request headers
     * @param string|null          $body    Request body
     *
     * @return HttpResponse Response object
     */
    protected function request(
        string $method,
        string $path,
        array $headers = [],
        ?string $body = null
    ): HttpResponse {
        $url = "http://localhost:" . self::$server_port . $path;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

        if (!empty($headers)) {
            $header_lines = [];
            foreach ($headers as $name => $value) {
                $header_lines[] = "$name: $value";
            }
            curl_setopt($ch, CURLOPT_HTTPHEADER, $header_lines);
        }

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $response = curl_exec($ch);
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $response_headers = substr($response, 0, $header_size);
        $response_body = substr($response, $header_size);

        return new HttpResponse(
            $status_code,
            $this->parseHeaders($response_headers),
            $response_body
        );
    }

    /**
     * Parses HTTP header string into associative array
     *
     * @param string $header_string Raw header string from response
     *
     * @return array<string,string> Parsed headers
     */
    protected function parseHeaders(string $header_string): array {
        $headers = [];
        $lines = explode("\r\n", $header_string);

        foreach ($lines as $line) {
            if (strpos($line, ':') !== false) {
                [$name, $value] = explode(':', $line, 2);
                $headers[trim($name)] = trim($value);
            }
        }

        return $headers;
    }
}
