@props(['course', 'block' => false])
@php
    $enrolment = auth()->check() && auth()->user()->isStudent()
        ? auth()->user()->enrolmentFor($course->id)
        : null;
@endphp
@if ($enrolment && $enrolment->status === 'approved')
    <span class="chip bg-success/10 text-success {{ $block ? 'justify-center px-5 py-3 text-[15px]' : '' }}">✓ Enrolled</span>
@elseif ($enrolment && $enrolment->status === 'pending')
    <span class="chip bg-accent/15 text-heading {{ $block ? 'justify-center px-5 py-3 text-[15px]' : '' }}">Enrolment Requested</span>
@elseif (auth()->check() && auth()->user()->isAdmin())
    <span class="chip bg-canvas text-muted {{ $block ? 'justify-center px-5 py-3 text-[15px]' : '' }}">Admin view</span>
@elseif ($course->effective_price !== null && (float) $course->effective_price > 0)
    <a href="{{ route('checkout.show', $course) }}"
       class="btn rounded-xl bg-accent px-5 py-3 text-heading hover:brightness-95 {{ $block ? 'block w-full text-center' : '' }}">Enrol &amp; Pay</a>
@elseif ($course->effective_price !== null)
    <a href="{{ route('enrol.create', $course) }}"
       class="btn rounded-xl bg-accent px-5 py-3 text-heading hover:brightness-95 {{ $block ? 'block w-full text-center' : '' }}">Enrol Free</a>
@else
    <a href="{{ route('enrol.create', $course) }}"
       class="btn rounded-xl bg-accent px-5 py-3 text-heading hover:brightness-95 {{ $block ? 'block w-full text-center' : '' }}">Enrol Now</a>
@endif
