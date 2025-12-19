# JNE Ongkir SDK

PHP SDK untuk cek ongkir JNE menggunakan web scraping.

> **⚠️ Disclaimer**: SDK ini menggunakan metode web scraping karena JNE tidak menyediakan public API. Perubahan struktur website JNE dapat mempengaruhi fungsi SDK ini.

## Requirements

- PHP >= 8.0
- Composer

## Installation

```bash
cd ongkir-jne
composer install
```

## Quick Start

```php
<?php
require 'vendor/autoload.php';

use Jne\JneClient;

$client = new JneClient();

// Cek tarif dengan kode lokasi
$rates = $client->checkRate('SRG10000', 'SOC10000', 1);

foreach ($rates as $rate) {
    echo "{$rate->serviceName}: {$rate->getFormattedPrice()} ({$rate->etd})\n";
}
```

## Usage

### Search Locations

```php
use Jne\JneClient;

$client = new JneClient();

// Search origin (kota asal)
$origins = $client->searchOrigin('SEMARANG');
foreach ($origins as $location) {
    echo "Code: {$location->code}, Label: {$location->label}\n";
}

// Search destination (kota tujuan)
$destinations = $client->searchDestination('SOLO');
```

### Check Shipping Rates

#### Method 1: Using Location Codes

```php
$rates = $client->checkRate('SRG10000', 'SOC10000', 1);

foreach ($rates as $rate) {
    echo "Service: {$rate->serviceName}\n";
    echo "Type: {$rate->serviceType}\n";
    echo "Price: {$rate->getFormattedPrice()}\n";
    echo "ETD: {$rate->etd}\n";
    echo "---\n";
}
```

#### Method 2: Using City Names

```php
$result = $client->getShippingInfo('JAKARTA', 'SURABAYA', 2);

echo "From: {$result['origin']->label}\n";
echo "To: {$result['destination']->label}\n";

foreach ($result['rates'] as $rate) {
    echo "{$rate->serviceName}: {$rate->getFormattedPrice()}\n";
}
```

## Laravel Integration

### 1. Copy SDK ke Project Laravel

```bash
# Copy folder src ke app/Services/Jne atau gunakan composer path repository
```

### 2. Buat Service Provider (Opsional)

```php
// app/Providers/JneServiceProvider.php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Jne\JneClient;

class JneServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(JneClient::class, function () {
            return new JneClient();
        });
    }
}
```

### 3. Gunakan di Controller

```php
// app/Http/Controllers/ShippingController.php
namespace App\Http\Controllers;

use Jne\JneClient;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function __construct(
        private JneClient $jne
    ) {}

    public function checkRate(Request $request)
    {
        $rates = $this->jne->checkRate(
            $request->origin,
            $request->destination,
            $request->weight
        );

        return response()->json([
            'success' => true,
            'data' => array_map(fn($r) => $r->toArray(), $rates),
        ]);
    }

    public function searchOrigin(Request $request)
    {
        $locations = $this->jne->searchOrigin($request->q);
        
        return response()->json([
            'success' => true,
            'data' => array_map(fn($l) => $l->toArray(), $locations),
        ]);
    }
}
```

### 4. Routes

```php
// routes/api.php
Route::get('/shipping/origins', [ShippingController::class, 'searchOrigin']);
Route::get('/shipping/destinations', [ShippingController::class, 'searchDestination']);
Route::post('/shipping/check-rate', [ShippingController::class, 'checkRate']);
```

## API Reference

### JneClient

| Method | Description | Returns |
|--------|-------------|---------|
| `searchOrigin(string $query)` | Search origin locations | `Location[]` |
| `searchDestination(string $query)` | Search destination locations | `Location[]` |
| `checkRate(string $origin, string $dest, int $weight)` | Check shipping rates | `ShippingRate[]` |
| `getShippingInfo(string $from, string $to, int $weight)` | Full shipping info | `array` |
| `setLanguage(string $lang)` | Set language (en/id) | `self` |

### Location DTO

```php
class Location {
    public readonly string $code;   // "SRG10000"
    public readonly string $label;  // "SEMARANG"
}
```

### ShippingRate DTO

```php
class ShippingRate {
    public readonly string $serviceName;  // "REG", "YES", "JTR"
    public readonly string $serviceType;  // "Document/Paket"
    public readonly int $price;           // 12000
    public readonly string $etd;          // "1-2 D"
    
    public function getFormattedPrice(): string;  // "IDR 12.000"
    public function toArray(): array;
}
```

## Error Handling

```php
use Jne\JneClient;
use Jne\JneException;

try {
    $rates = $client->checkRate('INVALID', 'INVALID', 1);
} catch (JneException $e) {
    echo "Error: " . $e->getMessage();
    echo "Code: " . $e->getErrorCode();
    // Codes: NETWORK_ERROR, PARSE_ERROR, NOT_FOUND, INVALID_INPUT
}
```

## License

MIT
