<?php

namespace Jne;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\DomCrawler\Crawler;
use Jne\DTO\Location;
use Jne\DTO\ShippingRate;

/**
 * JNE Ongkir Client
 * 
 * PHP SDK untuk cek ongkir JNE menggunakan web scraping
 * karena JNE tidak menyediakan public API.
 */
class JneClient
{
    private Client $httpClient;
    private string $baseUrl = 'https://jne.co.id';
    private string $language = 'en';

    public function __construct(?Client $httpClient = null)
    {
        $this->httpClient = $httpClient ?? new Client([
            'timeout' => 30,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.5',
            ],
        ]);
    }

    /**
     * Set language for response (en/id)
     */
    public function setLanguage(string $language): self
    {
        $this->language = $language;
        return $this;
    }

    /**
     * Search origin locations
     * 
     * @param string $query Search query (city name)
     * @return Location[]
     * @throws JneException
     */
    public function searchOrigin(string $query): array
    {
        return $this->searchLocation('api-origin', $query);
    }

    /**
     * Search destination locations
     * 
     * @param string $query Search query (city name)
     * @return Location[]
     * @throws JneException
     */
    public function searchDestination(string $query): array
    {
        return $this->searchLocation('api-destination', $query);
    }

    /**
     * Internal method to search locations
     * 
     * @param string $endpoint API endpoint (api-origin or api-destination)
     * @param string $query Search query
     * @return Location[]
     * @throws JneException
     */
    private function searchLocation(string $endpoint, string $query): array
    {
        if (empty(trim($query))) {
            throw JneException::invalidInput('Search query cannot be empty');
        }

        try {
            $response = $this->httpClient->get("{$this->baseUrl}/{$endpoint}", [
                'query' => ['search' => $query],
                'headers' => [
                    'Accept' => 'application/json',
                    'X-Requested-With' => 'XMLHttpRequest',
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!isset($body['data']) || !is_array($body['data'])) {
                return [];
            }

            return array_map(
                fn(array $item) => Location::fromArray($item),
                $body['data']
            );
        } catch (GuzzleException $e) {
            throw JneException::networkError(
                "Failed to search locations: " . $e->getMessage(),
                $e
            );
        }
    }

    /**
     * Check shipping rates
     * 
     * @param string $originCode Origin location code (e.g., "SRG10000")
     * @param string $destinationCode Destination location code (e.g., "SOC10000")
     * @param int $weight Weight in kilograms
     * @return ShippingRate[]
     * @throws JneException
     */
    public function checkRate(string $originCode, string $destinationCode, int $weight): array
    {
        if (empty($originCode) || empty($destinationCode)) {
            throw JneException::invalidInput('Origin and destination codes are required');
        }

        if ($weight < 1) {
            throw JneException::invalidInput('Weight must be at least 1 kg');
        }

        try {
            $langPrefix = $this->language === 'en' ? '/en' : '';
            $url = "{$this->baseUrl}{$langPrefix}/shipping-fee";

            $response = $this->httpClient->get($url, [
                'query' => [
                    'origin' => $originCode,
                    'destination' => $destinationCode,
                    'weight' => $weight,
                ],
            ]);

            $html = $response->getBody()->getContents();
            return $this->parseRatesFromHtml($html);

        } catch (GuzzleException $e) {
            throw JneException::networkError(
                "Failed to fetch shipping rates: " . $e->getMessage(),
                $e
            );
        }
    }

    /**
     * Parse shipping rates from HTML response
     * 
     * @param string $html HTML content
     * @return ShippingRate[]
     * @throws JneException
     */
    private function parseRatesFromHtml(string $html): array
    {
        try {
            $crawler = new Crawler($html);
            $rates = [];

            // Find the rates table - JNE uses a table structure for rates
            $rows = $crawler->filter('table tbody tr');

            if ($rows->count() === 0) {
                // Try alternative selectors
                $rows = $crawler->filter('.rate-result tr, .tariff-result tr, [class*="result"] tr');
            }

            if ($rows->count() === 0) {
                // Try finding divs with rate information
                $rateCards = $crawler->filter('[class*="card"], [class*="rate"], [class*="tariff"]');

                if ($rateCards->count() > 0) {
                    return $this->parseRatesFromCards($rateCards);
                }

                // No rates found - might be invalid origin/destination
                return [];
            }

            $rows->each(function (Crawler $row) use (&$rates) {
                $cells = $row->filter('td');

                if ($cells->count() >= 3) {
                    $serviceName = trim($cells->eq(0)->text());
                    $serviceType = $cells->count() > 3 ? trim($cells->eq(1)->text()) : 'Paket';
                    $priceText = $cells->count() > 3 ? trim($cells->eq(2)->text()) : trim($cells->eq(1)->text());
                    $etd = $cells->count() > 3 ? trim($cells->eq(3)->text()) : trim($cells->eq(2)->text());

                    // Skip header rows
                    if (strtoupper($serviceName) === 'SERVICE' || strtoupper($serviceName) === 'LAYANAN') {
                        return;
                    }

                    $price = $this->parsePrice($priceText);

                    if (!empty($serviceName) && $price > 0) {
                        $rates[] = new ShippingRate(
                            serviceName: $serviceName,
                            serviceType: $serviceType,
                            price: $price,
                            etd: $etd
                        );
                    }
                }
            });

            return $rates;

        } catch (\Exception $e) {
            throw JneException::parseError(
                "Failed to parse shipping rates: " . $e->getMessage(),
                $e
            );
        }
    }

    /**
     * Alternative parser for card-based layout
     */
    private function parseRatesFromCards(Crawler $cards): array
    {
        $rates = [];

        $cards->each(function (Crawler $card) use (&$rates) {
            $text = $card->text();

            // Try to extract service info from card text
            if (preg_match('/\b(REG|YES|OKE|JTR|SPS|CTCYES|CTCBUILDLOC|CTCOKE|CTCREG)\b/i', $text, $serviceMatch)) {
                $serviceName = strtoupper($serviceMatch[1]);

                // Extract price
                if (preg_match('/(?:IDR|Rp\.?)\s*([\d.,]+)/i', $text, $priceMatch)) {
                    $price = $this->parsePrice($priceMatch[1]);

                    // Extract ETD
                    $etd = '';
                    if (preg_match('/(\d+-\d+\s*(?:D|Day|Hari))/i', $text, $etdMatch)) {
                        $etd = $etdMatch[1];
                    }

                    if ($price > 0) {
                        $rates[] = new ShippingRate(
                            serviceName: $serviceName,
                            serviceType: 'Paket',
                            price: $price,
                            etd: $etd
                        );
                    }
                }
            }
        });

        return $rates;
    }

    /**
     * Parse price string to integer
     * 
     * @param string $priceText Price text (e.g., "IDR 12,000" or "12.000")
     * @return int Price in rupiah
     */
    private function parsePrice(string $priceText): int
    {
        // Remove currency prefix and whitespace
        $cleaned = preg_replace('/[^\d]/', '', $priceText);
        return (int) $cleaned;
    }

    /**
     * Get full shipping information
     * 
     * Convenience method that searches locations and gets rates
     * 
     * @param string $originName Origin city name
     * @param string $destinationName Destination city name
     * @param int $weight Weight in kg
     * @return array{origin: Location, destination: Location, rates: ShippingRate[]}
     * @throws JneException
     */
    public function getShippingInfo(string $originName, string $destinationName, int $weight): array
    {
        // Search origin
        $origins = $this->searchOrigin($originName);
        if (empty($origins)) {
            throw JneException::notFound("Origin location not found: {$originName}");
        }

        // Search destination
        $destinations = $this->searchDestination($destinationName);
        if (empty($destinations)) {
            throw JneException::notFound("Destination location not found: {$destinationName}");
        }

        // Use first match
        $origin = $origins[0];
        $destination = $destinations[0];

        // Get rates
        $rates = $this->checkRate($origin->code, $destination->code, $weight);

        return [
            'origin' => $origin,
            'destination' => $destination,
            'rates' => $rates,
        ];
    }
}
