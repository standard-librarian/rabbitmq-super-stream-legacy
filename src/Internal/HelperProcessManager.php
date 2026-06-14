<?php

namespace StreamLib\RabbitMqSuperStream\Internal;

use StreamLib\RabbitMqSuperStream\Config\SuperStreamConfig;
use StreamLib\RabbitMqSuperStream\Exception\AuthenticationException;
use StreamLib\RabbitMqSuperStream\Exception\ConnectionException;
use StreamLib\RabbitMqSuperStream\Exception\HelperStartupException;
use StreamLib\RabbitMqSuperStream\Exception\SuperStreamNotFoundException;

final class HelperProcessManager
{
    private $binaryResolver;
    private $manifestStore;
    private $transport;

    public function __construct(BinaryResolver $binaryResolver = null, HelperManifestStore $manifestStore = null, HttpJsonTransport $transport = null)
    {
        $this->binaryResolver = $binaryResolver ?: new BinaryResolver();
        $this->manifestStore = $manifestStore ?: new HelperManifestStore();
        $this->transport = $transport ?: new HttpJsonTransport();
    }

    public function ensureRunning(SuperStreamConfig $config)
    {
        if ($config->helperEndpoint !== null) {
            return array(
                'endpoint' => $this->normalizeEndpoint($config->helperEndpoint),
                'auth_token' => $config->helperAuthToken,
                'manifest' => array(
                    'endpoint' => $config->helperEndpoint,
                    'transport' => self::startsWith($config->helperEndpoint, 'unix://') ? 'unix' : 'tcp',
                    'pid' => 0,
                ),
            );
        }

        $runtimeDir = $config->runtimeBaseDirectory() . '/' . substr($config->configHash(), 0, 24);
        $this->ensureDirectory($runtimeDir);
        $lockHandle = fopen($runtimeDir . '/helper.lock', 'c+');
        if ($lockHandle === false) {
            throw new HelperStartupException(sprintf('Unable to open helper lock file in "%s".', $runtimeDir));
        }

        try {
            if (!flock($lockHandle, LOCK_EX)) {
                throw new HelperStartupException('Unable to acquire helper startup lock.');
            }

            $manifestPath = $runtimeDir . '/manifest.json';
            $tokenPath = $runtimeDir . '/auth.token';
            $configPath = $runtimeDir . '/config.json';
            $socketPath = $runtimeDir . '/helper.sock';
            $logPath = $runtimeDir . '/helper.log';
            $authToken = $this->loadOrCreateAuthToken($tokenPath);

            $manifest = $this->manifestStore->read($manifestPath);
            if ($manifest !== null && $this->isHealthy($manifest, $authToken, $config->helperRpcTimeoutMs)) {
                return array(
                    'endpoint' => $this->normalizeEndpoint((string) $manifest['endpoint']),
                    'auth_token' => $authToken,
                    'manifest' => $manifest,
                );
            }

            $this->cleanupStaleRuntime($manifest, $socketPath, $manifestPath);
            $encoded = json_encode(
                $config->toHelperPayload($authToken, $manifestPath, $socketPath, $logPath),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            );
            if ($encoded === false) {
                throw new HelperStartupException('Unable to encode helper configuration as JSON.');
            }
            file_put_contents($configPath, $encoded);

            $binary = $this->binaryResolver->resolve($config);
            $this->spawn($binary, $configPath, $logPath);

            $deadline = microtime(true) + ($config->helperStartupTimeoutMs / 1000);
            do {
                usleep(100000);
                $manifest = $this->manifestStore->read($manifestPath);
                if ($manifest !== null && $this->isHealthy($manifest, $authToken, $config->helperRpcTimeoutMs)) {
                    return array(
                        'endpoint' => $this->normalizeEndpoint((string) $manifest['endpoint']),
                        'auth_token' => $authToken,
                        'manifest' => $manifest,
                    );
                }
            } while (microtime(true) < $deadline);

            $this->throwStartupFailureFromLog($logPath, $runtimeDir);

            throw new HelperStartupException('The helper did not become healthy before the startup timeout elapsed.', array(
                'runtime_dir' => $runtimeDir,
                'log_path' => $logPath,
            ));
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    public function shutdown(SuperStreamConfig $config)
    {
        $helper = $this->ensureRunning($config);
        $this->transport->request(
            $helper['endpoint'],
            'POST',
            '/v1/shutdown',
            null,
            $helper['auth_token'],
            $config->helperRpcTimeoutMs
        );
    }

    private function cleanupStaleRuntime($manifest, $socketPath, $manifestPath)
    {
        if ($manifest !== null && isset($manifest['pid']) && function_exists('posix_kill')) {
            @posix_kill((int) $manifest['pid'], defined('SIGTERM') ? constant('SIGTERM') : 15);
        }

        @unlink($socketPath);
        @unlink($manifestPath);
    }

    private function ensureDirectory($directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new HelperStartupException(sprintf('Unable to create runtime directory "%s".', $directory));
        }

        @chmod($directory, 0700);
    }

    private function loadOrCreateAuthToken($path)
    {
        if (is_file($path)) {
            $existing = trim((string) file_get_contents($path));
            if ($existing !== '') {
                return $existing;
            }
        }

        $token = $this->randomHex(32);
        if (file_put_contents($path, $token) === false) {
            throw new HelperStartupException(sprintf('Unable to write helper auth token "%s".', $path));
        }

        @chmod($path, 0600);

        return $token;
    }

    private function spawn($binary, $configPath, $logPath)
    {
        if (!function_exists('proc_open')) {
            throw new HelperStartupException('The PHP function proc_open() is required to launch the helper process.');
        }

        $command = sprintf(
            'exec %s serve --config %s >> %s 2>&1 < /dev/null &',
            escapeshellarg($binary),
            escapeshellarg($configPath),
            escapeshellarg($logPath)
        );

        $process = proc_open(
            '/bin/sh -lc ' . escapeshellarg($command),
            array(
                0 => array('pipe', 'r'),
                1 => array('file', $logPath, 'a'),
                2 => array('file', $logPath, 'a'),
            ),
            $pipes
        );

        if (!is_resource($process)) {
            throw new HelperStartupException('Failed to start the helper process.');
        }

        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }

        proc_close($process);
    }

    private function isHealthy(array $manifest, $authToken, $timeoutMs)
    {
        if (!isset($manifest['endpoint'])) {
            return false;
        }

        try {
            $response = $this->transport->request(
                $this->normalizeEndpoint((string) $manifest['endpoint']),
                'GET',
                '/v1/health',
                null,
                $authToken,
                $timeoutMs
            );
        } catch (\Exception $e) {
            return false;
        }

        return isset($response['status']) && $response['status'] === 'ok';
    }

    private function normalizeEndpoint($endpoint)
    {
        if (self::startsWith($endpoint, 'unix://') || self::startsWith($endpoint, 'tcp://')) {
            return $endpoint;
        }

        if (
            preg_match('/^\d+\.\d+\.\d+\.\d+:\d+$/', $endpoint) === 1
            || preg_match('/^[A-Za-z0-9.-]+:\d+$/', $endpoint) === 1
            || preg_match('/^\[[0-9a-f:.]+\]:\d+$/i', $endpoint) === 1
        ) {
            return 'tcp://' . $endpoint;
        }

        return 'unix://' . $endpoint;
    }

    private function throwStartupFailureFromLog($logPath, $runtimeDir)
    {
        if (!is_file($logPath)) {
            return;
        }

        $contents = trim((string) file_get_contents($logPath));
        if ($contents === '') {
            return;
        }

        $message = $this->lastLogLine($contents);
        $context = array(
            'runtime_dir' => $runtimeDir,
            'log_path' => $logPath,
            'helper_log' => $contents,
        );

        $normalized = strtolower($message);
        if (self::contains($normalized, 'authentication failed')) {
            throw new AuthenticationException($message, $context);
        }

        if (self::contains($normalized, 'does not exist')) {
            throw new SuperStreamNotFoundException($message, $context);
        }

        if (self::contains($normalized, 'connect to the broker')) {
            throw new ConnectionException($message, $context);
        }
    }

    private function lastLogLine($contents)
    {
        $lines = preg_split('/\R/', $contents);
        if ($lines === false) {
            return $contents;
        }

        $lines = array_values(array_filter(array_map('trim', $lines), array($this, 'isNonEmptyString')));

        return $lines === array() ? $contents : (string) end($lines);
    }

    private function isNonEmptyString($line)
    {
        return $line !== '';
    }

    private function randomHex($bytes)
    {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($bytes));
        }

        if (function_exists('openssl_random_pseudo_bytes')) {
            $strong = false;
            $random = openssl_random_pseudo_bytes($bytes, $strong);
            if ($random !== false && $strong === true) {
                return bin2hex($random);
            }
        }

        throw new HelperStartupException('Unable to generate secure random bytes for the helper auth token.');
    }

    private static function startsWith($value, $prefix)
    {
        return substr($value, 0, strlen($prefix)) === $prefix;
    }

    private static function contains($value, $needle)
    {
        return $needle === '' || strpos($value, $needle) !== false;
    }
}
