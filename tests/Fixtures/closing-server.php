<?php

declare(strict_types=1);

/**
 * Keep-alive HTTP server for CurlTransportTest. It answers GET requests and
 * keeps the connection open; any other request is read completely and the
 * connection closed without an answer. Prints its port, then one line
 * "<connection> <method>" per request.
 */
$server = stream_socket_server('tcp://127.0.0.1:0');

if ($server === false) {
    exit(1);
}

echo substr((string)strrchr((string)stream_socket_get_name($server, false), ':'), 1), "\n";

$clients = [];
$buffers = [];
$accepted = 0;
$deadline = time() + 20;

while (time() < $deadline) {
    $read = [$server, ...array_values($clients)];
    $write = $except = null;

    if (stream_select($read, $write, $except, 1) < 1) {
        continue;
    }

    foreach ($read as $stream) {
        if ($stream === $server) {
            $client = stream_socket_accept($server);

            if ($client !== false) {
                $clients[++$accepted] = $client;
                $buffers[$accepted] = '';
            }

            continue;
        }

        $id = (int)array_search($stream, $clients, true);
        $chunk = (string)fread($stream, 65536);
        $buffers[$id] .= $chunk;

        if ($chunk === '') {
            fclose($stream);
            unset($clients[$id], $buffers[$id]);

            continue;
        }

        $parts = explode("\r\n\r\n", $buffers[$id], 2);
        $head = $parts[0];
        $body = $parts[1] ?? null;

        if ($body === null || (preg_match('~^content-length: (\d+)~im', $head, $match) === 1 && strlen($body) < (int)$match[1])) {
            continue;
        }

        $buffers[$id] = '';
        $method = strtok($head, ' ');
        echo "{$id} {$method}\n";

        if ($method === 'GET') {
            fwrite($stream, "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\nContent-Length: 2\r\n\r\n{}");
        } else {
            fclose($stream);
            unset($clients[$id], $buffers[$id]);
        }
    }
}
