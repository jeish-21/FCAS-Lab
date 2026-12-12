<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalProductController extends Controller
{
    private const UNAVAILABLE_MESSAGE = 'Products are temporarily unavailable. Please try again later.';

    public function index()
    {
        $baseUrl = rtrim((string) config('services.dummyjson.base_url'), '/');

        if ($baseUrl === '') {
            Log::warning('DummyJSON base URL is not configured.');

            return $this->unavailable(503);
        }

        try {
            $response = Http::baseUrl($baseUrl)
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(8)
                ->retry(2, 200, static function (Throwable $exception): bool {
                    return $exception instanceof ConnectionException
                        || ($exception instanceof RequestException && $exception->response->serverError());
                })
                ->get('/products', ['limit' => 10])
                ->throw();
        } catch (ConnectionException $exception) {
            Log::warning('DummyJSON connection failed.', [
                'exception' => $exception::class,
            ]);

            return $this->unavailable(503);
        } catch (RequestException $exception) {
            Log::warning('DummyJSON product request failed.', [
                'exception' => $exception::class,
                'status' => $exception->response->status(),
            ]);

            return $this->unavailable(502);
        }

        $payload = $response->json('products');

        if (! \is_array($payload)) {
            Log::warning('DummyJSON returned an invalid products payload.');

            return $this->unavailable(502);
        }

        $products = array_values(array_filter(
            $payload,
            static fn (mixed $product): bool => \is_array($product)
                && isset($product['id'], $product['title'], $product['price'])
                && is_numeric($product['id'])
                && \is_string($product['title'])
                && is_numeric($product['price'])
        ));

        if (\count($products) < 10) {
            Log::warning('DummyJSON returned fewer than 10 valid products.', [
                'product_count' => \count($products),
            ]);

            return $this->unavailable(502);
        }

        return view('external-products.index', [
            'products' => \array_slice($products, 0, 10),
            'error' => null,
        ]);
    }

    private function unavailable(int $status)
    {
        return response()->view('external-products.index', [
            'products' => [],
            'error' => self::UNAVAILABLE_MESSAGE,
        ], $status);
    }
}
