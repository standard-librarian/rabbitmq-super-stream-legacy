<?php

namespace StreamLib\RabbitMqSuperStream\Tests\Unit;

use PHPUnit\Framework\TestCase;
use StreamLib\RabbitMqSuperStream\Config\SuperStreamConfig;
use StreamLib\RabbitMqSuperStream\Internal\BinaryResolver;

final class BinaryResolverTest extends TestCase
{
    public function test_it_uses_an_explicit_helper_binary_override()
    {
        $directory = sys_get_temp_dir() . '/stream-lib-tests/' . $this->randomHex(6);
        mkdir($directory, 0700, true);
        $binary = $directory . '/helper';
        file_put_contents($binary, "#!/bin/sh\nexit 0\n");
        chmod($binary, 0700);

        $config = SuperStreamConfig::fromArray([
            'host' => 'rabbitmq',
            'port' => 5552,
            'username' => 'guest',
            'password' => 'guest',
            'vhost' => '/',
            'super_stream' => 'orders',
            'helper_binary' => $binary,
        ]);

        self::assertSame($binary, (new BinaryResolver())->resolve($config));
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
