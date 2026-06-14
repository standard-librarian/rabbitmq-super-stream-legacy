<?php

namespace StreamLib\RabbitMqSuperStream\Config;

use StreamLib\RabbitMqSuperStream\Exception\ConfigurationException;

final class SuperStreamConfig
{
    public $host;
    public $port;
    public $username;
    public $password;
    public $vhost;
    public $superStream;
    public $useTls;
    public $verifyTls;
    public $tlsServerName;
    public $connectTimeoutMs;
    public $confirmTimeoutMs;
    public $helperRpcTimeoutMs;
    public $helperStartupTimeoutMs;
    public $helperShutdownTimeoutMs;
    public $helperMaxQueueSize;
    public $helperTransportPreference;
    public $helperRuntimeDir;
    public $helperBinary;
    public $helperEndpoint;
    public $helperAuthToken;

    public function __construct(
        $host,
        $port,
        $username,
        $password,
        $vhost,
        $superStream,
        $useTls = false,
        $verifyTls = true,
        $tlsServerName = null,
        $connectTimeoutMs = 3000,
        $confirmTimeoutMs = 10000,
        $helperRpcTimeoutMs = 15000,
        $helperStartupTimeoutMs = 10000,
        $helperShutdownTimeoutMs = 5000,
        $helperMaxQueueSize = 1024,
        $helperTransportPreference = 'auto',
        $helperRuntimeDir = null,
        $helperBinary = null,
        $helperEndpoint = null,
        $helperAuthToken = null
    ) {
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
        $this->vhost = $vhost;
        $this->superStream = $superStream;
        $this->useTls = $useTls;
        $this->verifyTls = $verifyTls;
        $this->tlsServerName = $tlsServerName;
        $this->connectTimeoutMs = $connectTimeoutMs;
        $this->confirmTimeoutMs = $confirmTimeoutMs;
        $this->helperRpcTimeoutMs = $helperRpcTimeoutMs;
        $this->helperStartupTimeoutMs = $helperStartupTimeoutMs;
        $this->helperShutdownTimeoutMs = $helperShutdownTimeoutMs;
        $this->helperMaxQueueSize = $helperMaxQueueSize;
        $this->helperTransportPreference = $helperTransportPreference;
        $this->helperRuntimeDir = $helperRuntimeDir;
        $this->helperBinary = $helperBinary;
        $this->helperEndpoint = $helperEndpoint;
        $this->helperAuthToken = $helperAuthToken;

        $this->assertValid();
    }

    public static function fromArray(array $config)
    {
        return new self(
            self::string($config, 'host', '127.0.0.1'),
            self::int($config, 'port', 5552),
            self::string($config, 'username', 'guest'),
            self::stringAllowEmpty($config, 'password', 'guest'),
            self::string($config, 'vhost', '/'),
            self::string($config, 'super_stream'),
            self::bool($config, 'use_tls', false),
            self::bool($config, 'verify_tls', true),
            self::nullableString($config, 'tls_server_name'),
            self::int($config, 'connect_timeout_ms', 3000),
            self::int($config, 'confirm_timeout_ms', 10000),
            self::int($config, 'helper_rpc_timeout_ms', 15000),
            self::int($config, 'helper_startup_timeout_ms', 10000),
            self::int($config, 'helper_shutdown_timeout_ms', 5000),
            self::int($config, 'helper_max_queue_size', 1024),
            self::string($config, 'helper_transport_preference', 'auto'),
            self::nullableString($config, 'helper_runtime_dir'),
            self::nullableString($config, 'helper_binary') ?: self::envOrNull('SUPER_STREAM_HELPER_BINARY'),
            self::nullableString($config, 'helper_endpoint'),
            self::nullableString($config, 'helper_auth_token')
        );
    }

    public function localHelperSignature()
    {
        return array(
            'host' => $this->host,
            'port' => $this->port,
            'username' => $this->username,
            'password' => $this->password,
            'vhost' => $this->vhost,
            'super_stream' => $this->superStream,
            'use_tls' => $this->useTls,
            'verify_tls' => $this->verifyTls,
            'tls_server_name' => $this->tlsServerName,
            'connect_timeout_ms' => $this->connectTimeoutMs,
            'confirm_timeout_ms' => $this->confirmTimeoutMs,
            'helper_rpc_timeout_ms' => $this->helperRpcTimeoutMs,
            'helper_shutdown_timeout_ms' => $this->helperShutdownTimeoutMs,
            'helper_max_queue_size' => $this->helperMaxQueueSize,
            'helper_transport_preference' => $this->helperTransportPreference,
        );
    }

    public function configHash()
    {
        return hash('sha256', self::encodeJson($this->localHelperSignature()));
    }

    public function runtimeBaseDirectory()
    {
        $base = $this->helperRuntimeDir ?: self::defaultRuntimeDirectory();

        return rtrim($base, '/');
    }

    public function toHelperPayload($authToken, $manifestPath, $socketPath, $logPath)
    {
        return array(
            'connection' => array(
                'host' => $this->host,
                'port' => $this->port,
                'username' => $this->username,
                'password' => $this->password,
                'vhost' => $this->vhost,
                'super_stream' => $this->superStream,
                'use_tls' => $this->useTls,
                'verify_tls' => $this->verifyTls,
                'tls_server_name' => $this->tlsServerName,
                'connect_timeout_ms' => $this->connectTimeoutMs,
                'confirm_timeout_ms' => $this->confirmTimeoutMs,
            ),
            'runtime' => array(
                'protocol_version' => 1,
                'transport_preference' => $this->helperTransportPreference,
                'socket_path' => $socketPath,
                'manifest_path' => $manifestPath,
                'log_path' => $logPath,
                'auth_token' => $authToken,
                'rpc_timeout_ms' => $this->helperRpcTimeoutMs,
                'shutdown_timeout_ms' => $this->helperShutdownTimeoutMs,
                'max_queue_size' => $this->helperMaxQueueSize,
            ),
        );
    }

    private function assertValid()
    {
        if ($this->host === '') {
            throw new ConfigurationException('The "host" option must not be empty.');
        }

        if ($this->port < 1 || $this->port > 65535) {
            throw new ConfigurationException('The "port" option must be between 1 and 65535.');
        }

        if ($this->username === '') {
            throw new ConfigurationException('The "username" option must not be empty.');
        }

        if ($this->superStream === '') {
            throw new ConfigurationException('The "super_stream" option must not be empty.');
        }

        if (!in_array($this->helperTransportPreference, array('auto', 'unix', 'tcp'), true)) {
            throw new ConfigurationException('The "helper_transport_preference" option must be one of: auto, unix, tcp.');
        }

        if ($this->helperEndpoint !== null) {
            self::assertValidHelperEndpoint($this->helperEndpoint);
        }

        foreach (array(
            'connectTimeoutMs' => $this->connectTimeoutMs,
            'confirmTimeoutMs' => $this->confirmTimeoutMs,
            'helperRpcTimeoutMs' => $this->helperRpcTimeoutMs,
            'helperStartupTimeoutMs' => $this->helperStartupTimeoutMs,
            'helperShutdownTimeoutMs' => $this->helperShutdownTimeoutMs,
            'helperMaxQueueSize' => $this->helperMaxQueueSize,
        ) as $name => $value) {
            if ($value < 1) {
                throw new ConfigurationException(sprintf('The "%s" option must be greater than zero.', $name));
            }
        }
    }

    private static function string(array $config, $key, $default = null)
    {
        $value = array_key_exists($key, $config) ? $config[$key] : $default;

        if (!is_string($value) || $value === '') {
            throw new ConfigurationException(sprintf('The "%s" option must be a non-empty string.', $key));
        }

        return $value;
    }

    private static function nullableString(array $config, $key)
    {
        $value = array_key_exists($key, $config) ? $config[$key] : null;

        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value)) {
            throw new ConfigurationException(sprintf('The "%s" option must be a string or null.', $key));
        }

        return $value;
    }

    private static function stringAllowEmpty(array $config, $key, $default = null)
    {
        $value = array_key_exists($key, $config) ? $config[$key] : $default;

        if (!is_string($value)) {
            throw new ConfigurationException(sprintf('The "%s" option must be a string.', $key));
        }

        return $value;
    }

    private static function int(array $config, $key, $default = null)
    {
        $value = array_key_exists($key, $config) ? $config[$key] : $default;

        if (!is_int($value) && !(is_string($value) && is_numeric($value))) {
            throw new ConfigurationException(sprintf('The "%s" option must be an integer.', $key));
        }

        return (int) $value;
    }

    private static function bool(array $config, $key, $default)
    {
        $value = array_key_exists($key, $config) ? $config[$key] : $default;

        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value) || is_int($value)) {
            $converted = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($converted !== null) {
                return $converted;
            }
        }

        throw new ConfigurationException(sprintf('The "%s" option must be a boolean.', $key));
    }

    private static function envOrNull($name)
    {
        $value = getenv($name);

        return $value === false || $value === '' ? null : $value;
    }

    private static function assertValidHelperEndpoint($endpoint)
    {
        if (!self::isWellFormedHelperEndpoint($endpoint)) {
            throw new ConfigurationException(
                'The "helper_endpoint" option must be a Unix socket path or a TCP endpoint with a host and port. ' .
                'Leave it unset to let the package launch its own local helper. Do not point it at the RabbitMQ broker host.'
            );
        }
    }

    private static function assertValidTcpHelperEndpoint($endpoint)
    {
        $parts = parse_url($endpoint);
        $host = isset($parts['host']) ? $parts['host'] : null;
        $port = isset($parts['port']) ? $parts['port'] : null;

        if (!is_string($host) || $host === '' || !is_int($port) || $port < 1 || $port > 65535) {
            throw new ConfigurationException(
                'The "helper_endpoint" option must include both a host and port for TCP endpoints, for example ' .
                '"tcp://127.0.0.1:9081". Leave it unset to use the built-in local helper.'
            );
        }
    }

    private static function looksLikeHostPort($value)
    {
        if (preg_match('/^\[[0-9a-f:.]+\]:\d+$/i', $value) === 1) {
            return true;
        }

        return preg_match('/^[A-Za-z0-9.-]+:\d+$/', $value) === 1;
    }

    private static function isWellFormedHelperEndpoint($endpoint)
    {
        if (self::startsWith($endpoint, 'unix://')) {
            return substr($endpoint, 7) !== '';
        }

        if (self::startsWith($endpoint, 'tcp://')) {
            try {
                self::assertValidTcpHelperEndpoint($endpoint);

                return true;
            } catch (ConfigurationException $e) {
                return false;
            }
        }

        if (DIRECTORY_SEPARATOR === '/' && self::startsWith($endpoint, '/')) {
            return true;
        }

        if (self::looksLikeHostPort($endpoint)) {
            try {
                self::assertValidTcpHelperEndpoint('tcp://' . $endpoint);

                return true;
            } catch (ConfigurationException $e) {
                return false;
            }
        }

        return false;
    }

    private static function startsWith($value, $prefix)
    {
        return substr($value, 0, strlen($prefix)) === $prefix;
    }

    private static function defaultRuntimeDirectory()
    {
        if (DIRECTORY_SEPARATOR === '/') {
            return '/tmp/ssrs';
        }

        return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'ssrs';
    }

    private static function encodeJson($value)
    {
        $json = json_encode($value);
        if ($json === false) {
            throw new ConfigurationException('Unable to encode helper configuration as JSON.');
        }

        return $json;
    }
}
