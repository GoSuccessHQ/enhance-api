<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\Tests\Unit;

use GoSuccess\Enhance\Client\Configuration;
use GoSuccess\Enhance\Enum\HttpMethod;
use GoSuccess\Enhance\Exception\TransportException;
use GoSuccess\Enhance\Http\CurlTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Runs the cURL transport against a local server that drops connections.
 */
final class CurlTransportTest extends TestCase
{
    /** @var resource */
    private $process;

    /** @var array<int, resource> */
    private array $pipes = [];

    private string $url;

    protected function setUp(): void
    {
        $process = proc_open([PHP_BINARY, __DIR__ . '/../Fixtures/closing-server.php'], [1 => ['pipe', 'w']], $this->pipes);
        self::assertIsResource($process);
        $this->process = $process;
        $this->url = 'http://127.0.0.1:' . trim((string)fgets($this->pipes[1])) . '/';
    }

    protected function tearDown(): void
    {
        proc_terminate($this->process);
        proc_close($this->process);
    }

    /**
     * @return iterable<string, array{HttpMethod}>
     */
    public static function writingMethods(): iterable
    {
        foreach (HttpMethod::cases() as $method) {
            if ($method !== HttpMethod::GET) {
                yield $method->value => [$method];
            }
        }
    }

    #[DataProvider('writingMethods')]
    public function testAWritingRequestIsSentOnceWhenTheConnectionIsLost(HttpMethod $method): void
    {
        $transport = new CurlTransport();
        $this->send($transport, HttpMethod::GET);

        try {
            $this->send($transport, $method);
            self::fail('no exception');
        } catch (TransportException) {
            // The server received the request and closed the connection without an answer.
        }

        $this->send($transport, HttpMethod::GET);

        $requests = $this->requests(3);
        self::assertSame(['1 GET', "2 {$method->value}"], \array_slice($requests, 0, 2));
        self::assertStringEndsWith(' GET', $requests[2], 'the request was not sent again');
    }

    public function testReadingRequestsShareAConnection(): void
    {
        $transport = new CurlTransport();
        $this->send($transport, HttpMethod::GET);
        $this->send($transport, HttpMethod::GET);

        self::assertSame(['1 GET', '1 GET'], $this->requests(2));
    }

    private function send(CurlTransport $transport, HttpMethod $method): void
    {
        $payload = $method === HttpMethod::GET ? null : '{"n":1}';
        $transport->send($method, $this->url, ['Content-Type: application/json'], $payload, new Configuration($this->url, 'org', 'token'));
    }

    /**
     * The first requests the server received, as "<connection> <method>".
     *
     * @return list<string>
     */
    private function requests(int $count): array
    {
        $lines = [];

        while (\count($lines) < $count) {
            $lines[] = trim((string)fgets($this->pipes[1]));
        }

        return $lines;
    }
}
