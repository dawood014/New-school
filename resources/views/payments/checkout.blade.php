@extends('layouts.app')
@section('title', 'Redirecting to JazzCash')
@section('content')
    <div class="erp-card p-6">
        <h3 class="font-semibold">Secure JazzCash checkout</h3>
        <p class="mt-2 text-sm text-slate-500">You will be redirected to JazzCash. The school ERP does not collect card numbers.</p>
        <form id="jazzcash-checkout" method="POST" action="{{ $checkoutUrl }}">
            @foreach ($fields as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <button class="erp-btn mt-4" type="submit">Continue to JazzCash</button>
        </form>
    </div>
@endsection
