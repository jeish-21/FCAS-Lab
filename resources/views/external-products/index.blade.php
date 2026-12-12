@extends('layouts.app')

@section('title', 'External Product API')

@section('content')
<style>
    .external-products {
        max-width: 1000px;
        margin: 40px auto;
        padding: 28px;
        color: #1f2937;
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.1);
    }

    .external-products h1 {
        margin: 0 0 8px;
    }

    .external-products .description {
        margin: 0 0 22px;
        color: #64748b;
    }

    .external-products table {
        width: 100%;
        border-collapse: collapse;
    }

    .external-products th,
    .external-products td {
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
    }

    .external-products th {
        color: #ffffff;
        background: #1e3a5f;
    }

    .external-products .error {
        padding: 14px 16px;
        color: #842029;
        background: #f8d7da;
        border: 1px solid #f5c2c7;
        border-radius: 8px;
    }

    @media (max-width: 640px) {
        .external-products {
            margin: 16px;
            padding: 18px;
            overflow-x: auto;
        }
    }
</style>

<main class="external-products">
    <h1>External Product API Integration</h1>
    <p class="description">Product data retrieved from DummyJSON.</p>

    @if ($error)
        <div class="error" role="alert">{{ $error }}</div>
    @else
        <table>
            <thead>
                <tr>
                    <th scope="col">Product ID</th>
                    <th scope="col">Name</th>
                    <th scope="col">Price (USD)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td>{{ $product['id'] }}</td>
                        <td>{{ $product['title'] }}</td>
                        <td>${{ number_format((float) $product['price'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</main>
@endsection
