<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$url = $input['url'] ?? '';

if (!$url) {
    echo json_encode(['error' => 'No URL provided']);
    exit();
}

// REPLACE THIS WITH YOUR ACTUAL GOOGLE API KEY
// Get it from: https://console.cloud.google.com/apis/credentials
$API_KEY = 'YOUR_API_KEY';

$api_url = "https://safebrowsing.googleapis.com/v4/threatMatches:find?key=" . $API_KEY;

$payload = [
    'client' => [
        'clientId' => 'phishing-detector',
        'clientVersion' => '1.0.0'
    ],
    'threatInfo' => [
        'threatTypes' => [
            'MALWARE',
            'SOCIAL_ENGINEERING',
            'UNWANTED_SOFTWARE',
            'POTENTIALLY_HARMFUL_APPLICATION'
        ],
        'platformTypes' => ['ANY_PLATFORM'],
        'threatEntryTypes' => ['URL'],
        'threatEntries' => [
            ['url' => $url]
        ]
    ]
];

$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200) {
    http_response_code(500);
    echo json_encode(['error' => 'Safe Browsing API error', 'http_code' => $http_code]);
    exit();
}

$data = json_decode($response, true);
$isMalicious = isset($data['matches']) && count($data['matches']) > 0;

$threatTypes = [];
if ($isMalicious) {
    foreach ($data['matches'] as $match) {
        $threatTypes[] = $match['threatType'];
    }
}

echo json_encode([
    'isMalicious' => $isMalicious,
    'threatTypes' => $threatTypes
]);
?>