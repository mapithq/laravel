@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <h1>Checkout</h1>

    <form method="POST" action="{{ route('orders.store') }}">
        @csrf
        <label for="shipping_address">Shipping address</label>
        <input id="shipping_address" name="shipping_address" type="text" required>

        @can('create', App\Models\Order::class)
            <button type="submit">Confirm order</button>
        @endcan
    </form>

    <a href="{{ route('products.index') }}">Continue shopping</a>
@endsection
