<?php

require_once 'vendor/autoload.php';

use SendAfrica\Client;

$client = new Client('paste your api key here');

echo "Sending SMS...\n";

$result = $client->send('+255672342825', 'Hello! This is a test from the SendAfrica PHP SDK. It works!', 'SendAfrica');

echo "Sent!\n";
echo "Message ID: " . $result['message_id'] . "\n";
echo "Status: " . $result['status'] . "\n";
echo "Credits used: " . $result['credits_used'] . "\n";
echo "Cost: " . $result['cost'] . "\n";
