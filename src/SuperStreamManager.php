<?php

namespace StreamLib\RabbitMqSuperStream;

use InvalidArgumentException;

final class SuperStreamManager
{
    private $configurations;
    private $clients = array();

    public function __construct(array $configurations)
    {
        $this->configurations = $configurations;
    }

    public function connection($name = 'default')
    {
        if (isset($this->clients[$name])) {
            return $this->clients[$name];
        }

        if (!isset($this->configurations[$name])) {
            throw new InvalidArgumentException(sprintf('Undefined RabbitMQ super stream connection "%s".', $name));
        }

        $this->clients[$name] = new SuperStreamClient($this->configurations[$name]);

        return $this->clients[$name];
    }
}
