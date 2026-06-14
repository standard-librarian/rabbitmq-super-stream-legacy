<?php

namespace StreamLib\RabbitMqSuperStream\Message;

final class PublishResult
{
    public $requestId;
    public $messageId;
    public $confirmed;
    public $transport;
    public $helperPid;
    public $acceptedAt;
    public $confirmedAt;

    public function __construct($requestId, $messageId, $confirmed, $transport, $helperPid, $acceptedAt, $confirmedAt)
    {
        $this->requestId = $requestId;
        $this->messageId = $messageId;
        $this->confirmed = $confirmed;
        $this->transport = $transport;
        $this->helperPid = $helperPid;
        $this->acceptedAt = $acceptedAt;
        $this->confirmedAt = $confirmedAt;
    }

    public static function fromArray(array $payload)
    {
        return new self(
            (string) $payload['request_id'],
            isset($payload['message_id']) ? (string) $payload['message_id'] : null,
            (bool) (isset($payload['confirmed']) ? $payload['confirmed'] : false),
            (string) $payload['transport'],
            (int) $payload['helper_pid'],
            (string) $payload['accepted_at'],
            isset($payload['confirmed_at']) ? (string) $payload['confirmed_at'] : null
        );
    }
}
