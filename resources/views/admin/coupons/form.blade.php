@extends('layouts.admin')
@section('title', $coupon->exists ? 'Edit Coupon' : 'New Coupon')
@section('heading', $coupon->exists ? 'Edit Coupon' : 'New Coupon')
@section('content')
    <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}"
          class="card mx-auto max-w-2xl p-6 sm:p-8">
        @csrf
        @if ($coupon->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="code">Code</label>
                <input id="code" name="code" value="{{ old('code', $coupon->code) }}" required class="input uppercase" placeholder="e.g. ADMISSION10">
                @error('code') <p class="caption mt-1 text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="type">Type</label>
                <select id="type" name="type" class="input">
                    <option value="percent" @selected(old('type', $coupon->type) === 'percent')>Percent (%)</option>
                    <option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>Fixed amount (NPR)</option>
                </select>
            </div>
            <div>
                <label class="label" for="value">Value</label>
                <input id="value" name="value" type="number" step="0.01" min="0.01" value="{{ old('value', $coupon->value) }}" required class="input">
                @error('value') <p class="caption mt-1 text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="max_uses">Max uses (blank = unlimited)</label>
                <input id="max_uses" name="max_uses" type="number" min="1" value="{{ old('max_uses', $coupon->max_uses) }}" class="input">
            </div>
            <div>
                <label class="label" for="starts_at">Starts</label>
                <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\TH:i')) }}" class="input">
            </div>
            <div>
                <label class="label" for="expires_at">Expires</label>
                <input id="expires_at" name="expires_at" type="datetime-local" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}" class="input">
                @error('expires_at') <p class="caption mt-1 text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="course_id">Only for course (optional)</label>
                <select id="course_id" name="course_id" class="input">
                    <option value="">All courses</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((int) old('course_id', $coupon->course_id) === $course->id)>{{ $course->title }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="active" value="1" @checked(old('active', $coupon->active)) class="h-4 w-4 accent-[#2563eb]">
                Active
            </label>
        </div>
        <div class="mt-6 flex gap-2">
            <button class="btn rounded-xl bg-primary px-6 py-3 text-white hover:bg-primary-dark">Save coupon</button>
            <a href="{{ route('admin.coupons.index') }}" class="btn rounded-xl border border-line px-5 py-3 hover:border-primary hover:text-primary">Cancel</a>
        </div>
    </form>
@endsection
