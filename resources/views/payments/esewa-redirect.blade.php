@extends('layouts.app')
@section('title', 'Redirecting to eSewa — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-lg text-center">
        <div class="card p-8">
            <h1 class="h-sub">Redirecting to eSewa…</h1>
            <p class="mt-2 text-[15px] text-muted">Order {{ $order->order_number }} · {{ $order->total_label }}.
                Please do not close this page. If you are not redirected, use the button below.</p>
            <form id="esewa-form" method="POST" action="{{ $formUrl }}" class="mt-6">
                @foreach ($fields as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <button type="submit" class="btn rounded-xl bg-success px-6 py-3 text-white hover:brightness-95">Continue to eSewa</button>
            </form>
        </div>
    </div>
</section>
<script>document.getElementById('esewa-form').submit();</script>
@endsection
