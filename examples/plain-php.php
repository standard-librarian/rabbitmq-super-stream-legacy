<?php

require __DIR__ . '/../vendor/autoload.php';

use StreamLib\RabbitMqSuperStream\SuperStreamClient;

$client = new SuperStreamClient(array(
    'host' => '127.0.0.1',
    'port' => 5552,
    'username' => 'guest',
    'password' => 'guest',
    'vhost' => '/',
    'super_stream' => 'orders',
));

$result = $client->publish(
    json_encode(array('order_id' => 123)),
    'customer-123',
    'msg-123',
    array(),
    'application/json'
);

var_dump($result);
