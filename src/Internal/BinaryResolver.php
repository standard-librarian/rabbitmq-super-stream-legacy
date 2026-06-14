<?php

namespace StreamLib\RabbitMqSuperStream\Internal;

use StreamLib\RabbitMqSuperStream\Config\SuperStreamConfig;
use StreamLib\RabbitMqSuperStream\Exception\HelperBinaryNotFoundException;

final class BinaryResolver
{
    public function resolve(SuperStreamConfig $config)
    {
        $override = $config->helperBinary;
        if ($override !== null) {
            return $this->assertExecutable($override, true);
        }

        $platform = $this->platformKey();
        $source = dirname(dirname(__DIR__)) . '/resources/bin/' . $platform . '/rabbitmq-super-stream-helper';
        if (!is_file($source)) {
            throw new HelperBinaryNotFoundException(sprintf('No bundled helper binary is available for platform "%s".', $platform), array(
                'platform' => $platform,
                'source' => $source,
            ));
        }

        $cacheDir = sys_get_temp_dir() . '/stream-lib-rabbitmq-super-stream-legacy/bin/' . $platform;
        if (!is_dir($cacheDir) && !mkdir($cacheDir, 0700, true) && !is_dir($cacheDir)) {
            throw new HelperBinaryNotFoundException(sprintf('Unable to create helper binary cache directory "%s".', $cacheDir));
        }

        $target = $cacheDir . '/rabbitmq-super-stream-helper';
        if (!is_file($target) || sha1_file($source) !== sha1_file($target)) {
            if (!copy($source, $target)) {
                throw new HelperBinaryNotFoundException(sprintf('Unable to copy helper binary from "%s" to "%s".', $source, $target));
            }
        }

        @chmod($target, 0700);

        return $this->assertExecutable($target, false);
    }

    private function platformKey()
    {
        $family = $this->osFamily();
        switch ($family) {
            case 'Darwin':
                $os = 'darwin';
                break;
            case 'Linux':
                $os = 'linux';
                break;
            default:
                throw new HelperBinaryNotFoundException(sprintf('Unsupported operating system "%s".', PHP_OS));
        }

        $arch = strtolower((string) php_uname('m'));
        switch ($arch) {
            case 'x86_64':
            case 'amd64':
                $arch = 'amd64';
                break;
            case 'arm64':
            case 'aarch64':
                $arch = 'arm64';
                break;
            default:
                throw new HelperBinaryNotFoundException(sprintf('Unsupported architecture "%s".', $arch));
        }

        return $os . '-' . $arch;
    }

    private function assertExecutable($path, $userProvided)
    {
        if (!is_file($path)) {
            throw new HelperBinaryNotFoundException(sprintf('The helper binary "%s" does not exist.', $path));
        }

        if (!is_executable($path)) {
            @chmod($path, 0700);
        }

        if (!is_executable($path)) {
            throw new HelperBinaryNotFoundException(sprintf('The helper binary "%s" is not executable.', $path), array(
                'path' => $path,
                'user_provided' => $userProvided,
            ));
        }

        return $path;
    }

    private function osFamily()
    {
        if (stripos(PHP_OS, 'Darwin') === 0) {
            return 'Darwin';
        }

        if (stripos(PHP_OS, 'Linux') === 0) {
            return 'Linux';
        }

        return PHP_OS;
    }
}
