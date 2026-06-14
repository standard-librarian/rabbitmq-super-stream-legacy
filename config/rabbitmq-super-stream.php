<?php

$env = function ($name, $default = null) {
    $value = getenv($name);

    return $value === false || $value === '' ? $default : $value;
};

return array(
    'default' => 'default',
    'connections' => array(
        'default' => array(
            'host' => $env('RABBITMQ_STREAM_HOST', '127.0.0.1'),
            'port' => (int) $env('RABBITMQ_STREAM_PORT', 5552),
            'username' => $env('RABBITMQ_STREAM_USERNAME', 'guest'),
            'password' => $env('RABBITMQ_STREAM_PASSWORD', 'guest'),
            'vhost' => $env('RABBITMQ_STREAM_VHOST', '/'),
            'super_stream' => $env('RABBITMQ_SUPER_STREAM', 'orders'),
            'use_tls' => filter_var($env('RABBITMQ_STREAM_TLS', false), FILTER_VALIDATE_BOOLEAN),
            'verify_tls' => filter_var($env('RABBITMQ_STREAM_TLS_VERIFY', true), FILTER_VALIDATE_BOOLEAN),
            'tls_server_name' => $env('RABBITMQ_STREAM_TLS_SERVER_NAME'),
            'connect_timeout_ms' => (int) $env('RABBITMQ_STREAM_CONNECT_TIMEOUT_MS', 3000),
            'confirm_timeout_ms' => (int) $env('RABBITMQ_STREAM_CONFIRM_TIMEOUT_MS', 10000),
            'helper_rpc_timeout_ms' => (int) $env('RABBITMQ_STREAM_HELPER_RPC_TIMEOUT_MS', 15000),
            'helper_startup_timeout_ms' => (int) $env('RABBITMQ_STREAM_HELPER_STARTUP_TIMEOUT_MS', 10000),
            'helper_shutdown_timeout_ms' => (int) $env('RABBITMQ_STREAM_HELPER_SHUTDOWN_TIMEOUT_MS', 5000),
            'helper_max_queue_size' => (int) $env('RABBITMQ_STREAM_HELPER_MAX_QUEUE_SIZE', 1024),
            'helper_transport_preference' => $env('RABBITMQ_STREAM_HELPER_TRANSPORT', 'auto'),
            'helper_runtime_dir' => $env('RABBITMQ_STREAM_HELPER_RUNTIME_DIR', DIRECTORY_SEPARATOR === '/' ? '/tmp/ssrs' : null),
            'helper_binary' => $env('SUPER_STREAM_HELPER_BINARY'),
        ),
    ),
);
