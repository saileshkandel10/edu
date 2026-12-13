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
                    <div>
                        <label for="setting-{{ $key }}" class="label">{{ $label }}</label>
                        <input id="setting-{{ $key }}" name="{{ $key }}"
                               type="{{ $type === 'url' ? 'url' : 'text' }}"
                               value="{{ old($key, $values[$key] ?? '') }}"
                               class="input @error($key) border-red-400 @enderror">
                        @error($key) <p class="caption mt-1 text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        @endforeach

        <p class="caption mt-6 text-muted">
            Placeholder contact details stay clearly marked until Batch 0 real content arrives.
            Stats left blank show as “—” on the homepage rather than invented numbers.
        </p>

        <button type="submit" class="btn mt-6 rounded-xl bg-primary px-6 py-3 text-white transition hover:bg-primary-dark">
            Save settings
        </button>
    </form>
@endsection
