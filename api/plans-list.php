<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'status' => 'success',
    'success' => true,
    'count' => 6,
    'data' => [
        ['key' => 'premium', 'name' => 'Premium Plan', 'subtitle' => 'Unlock receipt features only', 'description' => 'Unlock receipt features only', 'duration' => '1 hour', 'price' => 500, 'currency' => 'NGN', 'receipt_only' => true, 'features' => ['Unlock receipt features']],
        ['key' => 'daily', 'name' => 'Daily Plan', 'subtitle' => 'Full access for 24 hours', 'description' => 'Full access for 24 hours', 'duration' => '1 day', 'price' => 2000, 'currency' => 'NGN', 'receipt_only' => false, 'features' => ['Unlimited transfers', 'Instant wallet credit', '24/7 support']],
        ['key' => 'weekly', 'name' => 'Weekly Plan', 'subtitle' => 'Full access for 7 days', 'description' => 'Full access for 7 days', 'duration' => '7 days', 'price' => 6000, 'currency' => 'NGN', 'receipt_only' => false, 'features' => ['Unlimited transfers', 'Instant wallet credit', 'Priority support']],
        ['key' => 'monthly', 'name' => 'Monthly Plan', 'subtitle' => 'Full access for 30 days', 'description' => 'Full access for 30 days', 'duration' => '30 days', 'price' => 20000, 'currency' => 'NGN', 'receipt_only' => false, 'features' => ['Unlimited transfers', 'Instant wallet credit', 'Priority support', 'Lower transfer fees']],
        ['key' => 'yearly', 'name' => 'Yearly Plan', 'subtitle' => 'Full access for 365 days', 'description' => 'Full access for 365 days', 'duration' => '365 days', 'price' => 70000, 'currency' => 'NGN', 'receipt_only' => false, 'features' => ['Unlimited transfers', 'Instant wallet credit', 'Dedicated support', 'Lower transfer fees']],
        ['key' => 'lifetime', 'name' => 'Lifetime Plan', 'subtitle' => 'One payment, access forever', 'description' => 'One payment, access forever', 'duration' => 'Lifetime', 'price' => 150000, 'currency' => 'NGN', 'receipt_only' => false, 'features' => ['Unlimited transfers', 'Instant wallet credit', 'Dedicated support', 'Lowest transfer fees', 'Never expires']]
    ]
]);
