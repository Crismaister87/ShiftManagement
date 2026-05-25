<?php

$serverKey = getenv('FCM_SERVER_KEY');
$deviceToken = getenv('FCM_DEVICE_TOKEN');

// Set the notification payload
$notificationPayload = [
    'title' => 'New Notification',
    'body' => 'This is a test notification',
    'LinkUrl' => 'check_in_out.php'
];

// Set the FCM request data
$data = [
    'to' => $deviceToken,
    'notification' => $notificationPayload,
];

// Convert the data to JSON
$jsonData = json_encode($data);

// Set the request headers
$headers = [
    'Content-Type: application/json',
    'Authorization: key=' . $serverKey,
];

// Initialize cURL and set the options
$ch = curl_init('https://fcm.googleapis.com/fcm/send');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

// Execute the cURL request
$response = curl_exec($ch);

// Check for errors
if ($response === false) {
    $error = curl_error($ch);
    // Handle the error
    echo 'FCM request failed: ' . $error;
} else {
    // Notification sent successfully
    echo 'Notification sent! with key BN0LcIMugQ5RNdLGVTGwkhrlVKjMXBO4UDoqZ-a3qebNkx-ScueMFqCLIQW0GyaNhdso8dsT7r8kh-4l3vAkVVs';
}

// Close cURL
curl_close($ch);

?>