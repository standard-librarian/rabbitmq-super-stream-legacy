<?php

namespace StreamLib\RabbitMqSuperStream\Exception;

use Exception;
use RuntimeException;

class SuperStreamException extends RuntimeException
{
    private $context;

    public function __construct($message, array $context = array(), $code = 0, Exception $previous = null)
    {
        $this->context = $context;

        parent::__construct($message, $code, $previous);
    }

    public function context()
    {
        return $this->context;
    }
}
