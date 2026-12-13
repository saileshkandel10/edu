@extends('layouts.admin')
@section('title', 'Site Settings')
@section('heading', 'Site Settings')
@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="card mx-auto max-w-4xl p-6 sm:p-8">
        @csrf
        @method('PUT')

        @foreach (collect($definitions)->groupBy(fn ($d) => $d[1]) as $group => $fields)
            <h2 class="mb-4 mt-8 font-heading text-lg font-bold first:mt-0">{{ ucfirst($group) }}</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($fields as $key => [$label, $fieldGroup, $type])
                    <div class="{{ $type === 'textarea' ? 'sm:col-span-2' : '' }}">
                        @if ($type === 'toggle')
                            <label class="flex items-center gap-2 pt-7 text-sm font-semibold">
                                <input type="checkbox" name="{{ $key }}" value="1"
                                       @checked(old($key, $values[$key] ?? '1') === '1' || old($key) === '1')
                                       class="h-4 w-4 accent-[#5A4BDA]">
                                {{ $label }}
                            </label>
                        @elseif ($type === 'textarea')
                            <label for="setting-{{ $key }}" class="label">{{ $label }}</label>
                            <textarea id="setting-{{ $key }}" name="{{ $key }}" rows="3"
                                      class="input @error($key) border-red-400 @enderror">{{ old($key, $values[$key] ?? '') }}</textarea>
                            @error($key) <p class="caption mt-1 text-red-600">{{ $message }}</p> @enderror
                        @else
                            <label for="setting-{{ $key }}" class="label">{{ $label }}</label>
                            <input id="setting-{{ $key }}" name="{{ $key }}"
                                   type="{{ $type === 'url' ? 'url' : 'text' }}"
                                   value="{{ old($key, $values[$key] ?? '') }}"
                                   class="input @error($key) border-red-400 @enderror">
                            @error($key) <p class="caption mt-1 text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach

        <p class="caption mt-6 text-muted">
            Placeholder contact details stay clearly marked until Batch 0 real content arrives.
            Stats left blank show as “—” on the homepage rather than invented numbers.
        </p>

        @isset($gatewayStatus)
            <div class="mt-6 rounded-xl bg-canvas px-4 py-3">
                <p class="text-sm font-bold">Payment configuration status</p>
                <p class="caption mt-1 text-muted">Gateway secrets are set only via server environment variables
                    (ESEWA_* / KHALTI_*) and are never shown here. Manual checkout appears only after bank/wallet
                    details above are filled in.</p>
                <p class="mt-2 flex flex-wrap gap-2">
                    @foreach ($gatewayStatus as $label => $configured)
                        <span class="chip {{ $configured ? 'bg-success/10 text-success' : 'bg-accent/15 text-heading' }}">
                            {{ $label }}: {{ $configured ? 'configured' : 'not configured' }}
                        </span>
                    @endforeach
                </p>
            </div>
        @endisset

        <button type="submit" class="btn mt-6 rounded-xl bg-primary px-6 py-3 text-white transition hover:bg-primary-dark">
            Save settings
        </button>
    </form>
@endsection
