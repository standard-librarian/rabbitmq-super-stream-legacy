<?php

namespace StreamLib\RabbitMqSuperStream\Tests\Integration;

use PHPUnit\Framework\TestCase;
use StreamLib\RabbitMqSuperStream\Exception\AuthenticationException;
use StreamLib\RabbitMqSuperStream\SuperStreamClient;

final class PublishIntegrationTest extends TestCase
{
    public static function setUpBeforeClass()
    {
        if (getenv('RUN_STREAM_INTEGRATION_TESTS') !== '1') {
            return;
        }

        $command = sprintf(
            'cd %s && go run ./cmd/declare-super-stream --host %s --port %s --username %s --password %s --vhost %s --super-stream %s',
            escapeshellarg(dirname(dirname(__DIR__)) . '/go'),
            escapeshellarg(getenv('RABBITMQ_STREAM_HOST') ?: '127.0.0.1'),
            escapeshellarg(getenv('RABBITMQ_STREAM_PORT') ?: '5552'),
            escapeshellarg(getenv('RABBITMQ_STREAM_USERNAME') ?: 'guest'),
            escapeshellarg(getenv('RABBITMQ_STREAM_PASSWORD') ?: 'guest'),
            escapeshellarg(getenv('RABBITMQ_STREAM_VHOST') ?: '/'),
            escapeshellarg(getenv('RABBITMQ_SUPER_STREAM') ?: 'orders')
        );

        exec($command, $output, $exitCode);
        self::assertSame(0, $exitCode, implode("\n", $output));
    }

    public function test_it_publishes_to_rabbitmq_super_stream_and_confirms_delivery()
    {
        if (getenv('RUN_STREAM_INTEGRATION_TESTS') !== '1') {
            $this->markTestSkipped('Integration tests are disabled. Set RUN_STREAM_INTEGRATION_TESTS=1.');
        }

        $messageId = 'test-' . $this->randomHex(8);
        $client = new SuperStreamClient($this->baseConfig());

        $result = $client->publish(
            json_encode(array('message_id' => $messageId)),
            'customer-123',
            $messageId,
            array(),
            'application/json'
        );

        self::assertTrue($result->confirmed);
        self::assertSame($messageId, $result->messageId);

        $command = sprintf(
            'cd %s && go run ./cmd/consume-once --host %s --port %s --username %s --password %s --vhost %s --super-stream %s --message-id %s',
            escapeshellarg(dirname(dirname(__DIR__)) . '/go'),
            escapeshellarg(getenv('RABBITMQ_STREAM_HOST') ?: '127.0.0.1'),
            escapeshellarg(getenv('RABBITMQ_STREAM_PORT') ?: '5552'),
            escapeshellarg(getenv('RABBITMQ_STREAM_USERNAME') ?: 'guest'),
            escapeshellarg(getenv('RABBITMQ_STREAM_PASSWORD') ?: 'guest'),
            escapeshellarg(getenv('RABBITMQ_STREAM_VHOST') ?: '/'),
            escapeshellarg(getenv('RABBITMQ_SUPER_STREAM') ?: 'orders'),
            escapeshellarg($messageId)
        );

        exec($command, $output, $exitCode);
        self::assertSame(0, $exitCode, implode("\n", $output));
    }

    public function test_it_maps_authentication_failures_to_php_exceptions()
    {
        if (getenv('RUN_STREAM_INTEGRATION_TESTS') !== '1') {
            $this->markTestSkipped('Integration tests are disabled. Set RUN_STREAM_INTEGRATION_TESTS=1.');
        }

        $this->expectException(AuthenticationException::class);

        $config = $this->baseConfig();
        $config['password'] = 'definitely-wrong';

        $client = new SuperStreamClient($config);
        $client->publish('{"ping":true}', 'customer-123');
    }

    /**
     * @return array<string, mixed>
     */
    private function baseConfig()
    {
        return array(
            'host' => getenv('RABBITMQ_STREAM_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('RABBITMQ_STREAM_PORT') ?: 5552),
            'username' => getenv('RABBITMQ_STREAM_USERNAME') ?: 'guest',
            'password' => getenv('RABBITMQ_STREAM_PASSWORD') ?: 'guest',
            'vhost' => getenv('RABBITMQ_STREAM_VHOST') ?: '/',
            'super_stream' => getenv('RABBITMQ_SUPER_STREAM') ?: 'orders',
            'helper_binary' => getenv('SUPER_STREAM_HELPER_BINARY') ?: null,
        );
    }

    private function randomHex($bytes)
    {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($bytes));
        }

        $strong = false;
        $random = openssl_random_pseudo_bytes($bytes, $strong);
        if ($random === false) {
            self::fail('Unable to generate random bytes for test message id.');
        }

        return bin2hex($random);
    }
}
