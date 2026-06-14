<?php

namespace StreamLib\RabbitMqSuperStream\Tests\Unit;

use PHPUnit\Framework\TestCase;
use StreamLib\RabbitMqSuperStream\Internal\HttpJsonTransport;

final class HttpJsonTransportTest extends TestCase
{
    public function test_it_sends_requests_over_unix_domain_sockets()
    {
        $directory = sys_get_temp_dir() . '/stream-lib-tests/' . $this->randomHex(6);
        mkdir($directory, 0700, true);

        $socketPath = $directory . '/helper.sock';
        $readyFile = $directory . '/unix.ready';
        $responseJson = json_encode(array(
            'status' => 'ok',
            'result' => array('transport' => 'unix'),
        ));

        $process = $this->spawnEchoServer('unix://' . $socketPath, 'secret', $readyFile, $responseJson);
        try {
            $this->waitForReadyFile($readyFile);
            $response = (new HttpJsonTransport())->request('unix://' . $socketPath, 'GET', '/v1/health', null, 'secret', 2000);

            self::assertSame('ok', $response['status']);
            self::assertSame('unix', $response['result']['transport']);
        } finally {
            $this->stopProcess($process);
        }
    }

    public function test_it_sends_requests_over_tcp()
    {
        $directory = sys_get_temp_dir() . '/stream-lib-tests/' . $this->randomHex(6);
        mkdir($directory, 0700, true);

        $readyFile = $directory . '/tcp.ready';
        $responseJson = json_encode(array(
            'status' => 'ok',
            'result' => array('transport' => 'tcp'),
        ));

        $process = $this->spawnEchoServer('tcp://127.0.0.1:0', 'secret', $readyFile, $responseJson);
        try {
            $this->waitForReadyFile($readyFile);
            $endpoint = 'tcp://' . trim((string) file_get_contents($readyFile));
            $response = (new HttpJsonTransport())->request($endpoint, 'GET', '/v1/health', null, 'secret', 2000);

            self::assertSame('ok', $response['status']);
            self::assertSame('tcp', $response['result']['transport']);
        } finally {
            $this->stopProcess($process);
        }
    }

    private function spawnEchoServer($endpoint, $token, $readyFile, $responseJson)
    {
        $command = sprintf(
            '%s %s %s %s %s',
            escapeshellarg(PHP_BINARY),
            escapeshellarg(dirname(__DIR__) . '/Support/http_echo_server.php'),
            escapeshellarg($endpoint),
            escapeshellarg($token),
            escapeshellarg($readyFile)
        );

        $process = proc_open(
            $command,
            array(
                0 => array('pipe', 'r'),
                1 => array('pipe', 'w'),
                2 => array('pipe', 'w'),
            ),
            $pipes,
            dirname(dirname(__DIR__)),
            array('TEST_RESPONSE_JSON' => $responseJson)
        );

        self::assertTrue(is_resource($process));
        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        return $process;
    }

    private function waitForReadyFile($path)
    {
        $deadline = microtime(true) + 3;
        while (microtime(true) < $deadline) {
            if (is_file($path) && trim((string) file_get_contents($path)) !== '') {
                return;
            }
            usleep(50000);
        }

        self::fail(sprintf('Timed out waiting for ready file "%s".', $path));
    }

    private function stopProcess($process)
    {
        if (is_resource($process)) {
            proc_terminate($process);
            proc_close($process);
        }
    }

    private function randomHex($bytes)
    {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($bytes));
        }

        $strong = false;
        $random = openssl_random_pseudo_bytes($bytes, $strong);
        if ($random === false) {
            self::fail('Unable to generate random bytes for test runtime directory.');
        }

        return bin2hex($random);
    }
}
