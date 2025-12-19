<?php
/**
 * Contoh: Search lokasi JNE
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Jne\JneClient;
use Jne\JneException;

$client = new JneClient();

try {
    echo "=== JNE Location Search Example ===\n\n";

    // Search origin locations
    echo "Searching for origin: SEMARANG\n";
    $origins = $client->searchOrigin('SEMARANG');

    echo "Found " . count($origins) . " locations:\n";
    foreach ($origins as $location) {
        echo "  - Code: {$location->code}, Label: {$location->label}\n";
    }

    echo "\n";

    // Search destination locations
    echo "Searching for destination: SOLO\n";
    $destinations = $client->searchDestination('SOLO');

    echo "Found " . count($destinations) . " locations:\n";
    foreach ($destinations as $location) {
        echo "  - Code: {$location->code}, Label: {$location->label}\n";
    }

} catch (JneException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Error Code: " . $e->getErrorCode() . "\n";
}
