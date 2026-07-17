<?php

require_once 'vendor/autoload.php';

use SendAfrica\Client;

$client = new Client('00d9ee6fbf3c57ada67a61450a31e087261cc234c7997efe7fb3bcc220b45a46');

echo "Sending SMS...\n";

$result = $client->send('+255672342825', 'Hello! This is a test from the SendAfrica PHP SDK. It works!', 'SendAfrica');

echo "Sent!\n";
echo "Message ID: " . $result['message_id'] . "\n";
echo "Status: " . $result['status'] . "\n";
echo "Credits used: " . $result['credits_used'] . "\n";
echo "Cost: " . $result['cost'] . "\n";
