<?php
/**
 * Contoh: Cek tarif/ongkir JNE
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Jne\JneClient;
use Jne\JneException;

$client = new JneClient();

try {
    echo "=== JNE Shipping Rate Checker ===\n\n";

    // Method 1: Using location codes directly
    echo "Method 1: Check rate with location codes\n";
    echo "From: SRG10200 (KUDUS) To: CGK10000 (JAKARTA) Weight: 1 kg\n\n";

    $rates = $client->checkRate('SRG10200', 'CGK10000', 1);

    if (empty($rates)) {
        echo "No rates found. Please check the origin/destination codes.\n";
    } else {
        echo "Available Services:\n";
        echo str_repeat("-", 60) . "\n";
        printf("%-10s %-15s %-15s %s\n", "Service", "Type", "Price", "ETD");
        echo str_repeat("-", 60) . "\n";

        foreach ($rates as $rate) {
            printf(
                "%-10s %-15s %-15s %s\n",
                $rate->serviceName,
                $rate->serviceType,
                $rate->getFormattedPrice(),
                $rate->etd
            );
        }
    }

    echo "\n\n";

    // Method 2: Using city names (auto search)
    echo "Method 2: Check rate with city names\n";
    echo "From: KUDUS To: JAKARTA Weight: 1 kg\n\n";

    $result = $client->getShippingInfo('KUDUS', 'JAKARTA', 1);

    echo "Origin: {$result['origin']->label} ({$result['origin']->code})\n";
    echo "Destination: {$result['destination']->label} ({$result['destination']->code})\n\n";

    if (empty($result['rates'])) {
        echo "No rates found.\n";
    } else {
        echo "Available Services:\n";
        echo str_repeat("-", 60) . "\n";

        foreach ($result['rates'] as $rate) {
            printf(
                "%-10s %-15s %-15s %s\n",
                $rate->serviceName,
                $rate->serviceType,
                $rate->getFormattedPrice(),
                $rate->etd
            );
        }
    }

} catch (JneException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Error Code: " . $e->getErrorCode() . "\n";
}
