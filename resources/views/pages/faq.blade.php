@extends('layouts.app')
@section('title', 'Frequently Asked Questions — Aarem')
@section('content')
<x-page-hero eyebrow="FAQ" title="Frequently Asked Questions" />
<section class="section !pt-10">
    <div class="wrap">
        @if ($faqs->isNotEmpty())
            <div class="grid max-w-3xl gap-3">
                @foreach ($faqs as $i => $faq)<x-faq-item :item="$faq" :open="$i === 0" />@endforeach
            </div>
        @else
            <x-empty-state title="FAQs coming soon" desc="Common questions and answers will be published here. Contact us for help in the meantime." />
        @endif
    </div>
</section>
@endsection
