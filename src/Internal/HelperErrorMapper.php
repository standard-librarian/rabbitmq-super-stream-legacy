<?php

namespace StreamLib\RabbitMqSuperStream\Internal;

use StreamLib\RabbitMqSuperStream\Exception\AuthenticationException;
use StreamLib\RabbitMqSuperStream\Exception\ConfigurationException;
use StreamLib\RabbitMqSuperStream\Exception\ConnectionException;
use StreamLib\RabbitMqSuperStream\Exception\HelperStartupException;
use StreamLib\RabbitMqSuperStream\Exception\HelperTransportException;
use StreamLib\RabbitMqSuperStream\Exception\PublishIndeterminateException;
use StreamLib\RabbitMqSuperStream\Exception\PublishRejectedException;
use StreamLib\RabbitMqSuperStream\Exception\SuperStreamNotFoundException;

final class HelperErrorMapper
{
    public function map(array $payload)
    {
        $message = isset($payload['message']) ? (string) $payload['message'] : 'The helper returned an unknown error.';
        $context = isset($payload['details']) && is_array($payload['details']) ? $payload['details'] : array();
        $code = isset($payload['code']) ? (string) $payload['code'] : 'helper_transport_error';

        switch ($code) {
            case 'configuration_error':
            case 'validation_failed':
                return new ConfigurationException($message, $context);
            case 'authentication_failed':
            case 'helper_unauthorized':
                return new AuthenticationException($message, $context);
            case 'connection_failed':
                return new ConnectionException($message, $context);
            case 'super_stream_not_found':
                return new SuperStreamNotFoundException($message, $context);
            case 'publish_rejected':
                return new PublishRejectedException($message, $context);
            case 'publish_indeterminate':
                return new PublishIndeterminateException($message, $context);
            case 'helper_startup_failed':
                return new HelperStartupException($message, $context);
            default:
                return new HelperTransportException($message, $context);
        }
    }
}
