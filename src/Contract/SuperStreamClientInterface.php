<?php

namespace StreamLib\RabbitMqSuperStream\Contract;

interface SuperStreamClientInterface
{
    /**
     * @param string $body
     * @param string $routingKey
     * @param string|null $messageId
     * @param array<string, scalar|null> $headers
     * @param string|null $contentType
     * @param string|null $correlationId
     * @param bool $waitForConfirm
     * @param int|null $confirmTimeoutMs
     * @return \StreamLib\RabbitMqSuperStream\Message\PublishResult
     */
    public function publish(
        $body,
        $routingKey,
        $messageId = null,
        array $headers = array(),
        $contentType = null,
        $correlationId = null,
        $waitForConfirm = true,
        $confirmTimeoutMs = null
    );

    /**
     * @return array<string, mixed>
     */
    public function healthCheck();

    public function closeHelper();
}
