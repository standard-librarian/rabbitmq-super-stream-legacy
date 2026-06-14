<?php

namespace StreamLib\RabbitMqSuperStream;

use StreamLib\RabbitMqSuperStream\Config\SuperStreamConfig;
use StreamLib\RabbitMqSuperStream\Contract\SuperStreamClientInterface;
use StreamLib\RabbitMqSuperStream\Exception\HelperTransportException;
use StreamLib\RabbitMqSuperStream\Internal\HelperErrorMapper;
use StreamLib\RabbitMqSuperStream\Internal\HelperProcessManager;
use StreamLib\RabbitMqSuperStream\Internal\HttpJsonTransport;
use StreamLib\RabbitMqSuperStream\Message\PublishResult;

final class SuperStreamClient implements SuperStreamClientInterface
{
    private $config;
    private $transport;
    private $helperProcessManager;
    private $errorMapper;

    public function __construct($config, HttpJsonTransport $transport = null, HelperProcessManager $helperProcessManager = null, HelperErrorMapper $errorMapper = null)
    {
        $this->config = is_array($config) ? SuperStreamConfig::fromArray($config) : $config;
        $this->transport = $transport ?: new HttpJsonTransport();
        $this->helperProcessManager = $helperProcessManager ?: new HelperProcessManager();
        $this->errorMapper = $errorMapper ?: new HelperErrorMapper();
    }

    public function publish(
        $body,
        $routingKey,
        $messageId = null,
        array $headers = array(),
        $contentType = null,
        $correlationId = null,
        $waitForConfirm = true,
        $confirmTimeoutMs = null
    ) {
        $helper = $this->helperProcessManager->ensureRunning($this->config);
        $requestId = self::randomHex(16);

        $response = $this->transport->request(
            $helper['endpoint'],
            'POST',
            '/v1/publish',
            array(
                'protocol_version' => 1,
                'request_id' => $requestId,
                'message' => array(
                    'body_base64' => base64_encode($body),
                    'routing_key' => $routingKey,
                    'message_id' => $messageId,
                    'correlation_id' => $correlationId,
                    'content_type' => $contentType,
                    'headers' => $headers === array() ? new \stdClass() : $headers,
                ),
                'options' => array(
                    'wait_for_confirm' => $waitForConfirm,
                    'confirm_timeout_ms' => $confirmTimeoutMs === null ? $this->config->confirmTimeoutMs : $confirmTimeoutMs,
                ),
            ),
            $helper['auth_token'],
            $this->config->helperRpcTimeoutMs
        );

        if (!isset($response['status']) || $response['status'] !== 'ok') {
            throw $this->errorMapper->map(isset($response['error']) && is_array($response['error']) ? $response['error'] : array());
        }

        $result = isset($response['result']) && is_array($response['result']) ? $response['result'] : array();
        $result['request_id'] = $requestId;

        return PublishResult::fromArray($result);
    }

    public function healthCheck()
    {
        $helper = $this->helperProcessManager->ensureRunning($this->config);
        $response = $this->transport->request(
            $helper['endpoint'],
            'GET',
            '/v1/health',
            null,
            $helper['auth_token'],
            $this->config->helperRpcTimeoutMs
        );

        if (!isset($response['status']) || $response['status'] !== 'ok') {
            throw $this->errorMapper->map(isset($response['error']) && is_array($response['error']) ? $response['error'] : array());
        }

        return $response;
    }

    public function closeHelper()
    {
        $this->helperProcessManager->shutdown($this->config);
    }

    private static function randomHex($bytes)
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

        throw new HelperTransportException('Unable to generate secure random bytes for the helper request id.');
    }
}
