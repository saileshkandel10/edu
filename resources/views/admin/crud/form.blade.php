@extends('layouts.admin')
@section('title', ($item ? 'Edit ' : 'New ').$config['singular'])
@section('heading', ($item ? 'Edit ' : 'New ').$config['singular'])
@section('content')
    <form method="POST" enctype="multipart/form-data"
          action="{{ $item ? route($config['route'].'.update', $item->id) : route($config['route'].'.store') }}"
          class="card mx-auto max-w-4xl p-6 sm:p-8">
        @csrf
        @if ($item) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ($config['fields'] as $name => $field)
                @php
                    $type = $field['type'] ?? 'text';
                    $full = in_array($type, ['textarea', 'multiselect_model'], true);
                    $current = $item?->{$name};
                    if ($type === 'multiselect_model' && $item) {
                        $current = $item->{$field['relation'] ?? $name}->pluck('id')->all();
                    }
                    $value = old($name, $current);
                    if ($type === 'datetime' && $value) {
                        $value = \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i');
                    }
                    if ($type === 'date' && $value) {
                        $value = \Illuminate\Support\Carbon::parse($value)->format('Y-m-d');
                    }
                @endphp
                <div class="{{ $full ? 'sm:col-span-2' : '' }}">
                    @if ($type === 'checkbox')
                        <label class="flex items-center gap-3 rounded-xl border border-line px-4 py-3">
                            <input type="checkbox" name="{{ $name }}" value="1"
                                   @checked(old($name, $current))
                                   class="h-5 w-5 rounded border-line text-primary">
                            <span class="text-sm font-semibold">{{ $field['label'] }}</span>
                        </label>
                    @else
                        <label for="field-{{ $name }}" class="label">{{ $field['label'] }}</label>

                        @if ($type === 'textarea')
                            <textarea id="field-{{ $name }}" name="{{ $name }}" rows="{{ in_array($name, ['body', 'answer', 'quote', 'description', 'bio'], true) ? 6 : 4 }}"
                                      class="input @error($name) border-red-400 @enderror">{{ $value }}</textarea>
                        @elseif ($type === 'select' || $type === 'select_model')
                            <select id="field-{{ $name }}" name="{{ $name }}" class="input @error($name) border-red-400 @enderror">
                                <option value="">— Select —</option>
                                @foreach (($options[$name] ?? []) as $optionValue => $optionLabel)
                                    <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                @endforeach
                            </select>
                        @elseif ($type === 'multiselect_model')
                            <div class="grid max-h-48 gap-2 overflow-y-auto rounded-xl border border-line p-3 sm:grid-cols-2">
                                @forelse (($options[$name] ?? []) as $optionValue => $optionLabel)
                                    <label class="flex items-center gap-2 text-sm font-medium">
                                        <input type="checkbox" name="{{ $name }}[]" value="{{ $optionValue }}"
                                               @checked(in_array($optionValue, (array) $value))
                                               class="h-4 w-4 rounded border-line text-primary">
                                        {{ $optionLabel }}
                                    </label>
                                @empty
                                    <p class="caption text-muted">Nothing to select yet — create records first.</p>
                                @endforelse
                            </div>
                        @elseif (in_array($type, ['image', 'file'], true))
                            @if ($item && $current)
                                <div class="mb-2 flex items-center gap-3">
                                    @if ($type === 'image')
                                        <img src="{{ str_starts_with($current, 'images/') ? asset($current) : asset('storage/'.$current) }}"
                                             alt="Current {{ strtolower($field['label']) }}" class="h-14 w-20 rounded-lg border border-line object-cover">
                                    @endif
                                    <span class="caption break-all text-muted">Current: {{ $current }}</span>
                                </div>
                            @endif
                            <input id="field-{{ $name }}" name="{{ $name }}" type="file"
                                   accept="{{ $type === 'image' ? 'image/*' : 'application/pdf' }}"
                                   class="input @error($name) border-red-400 @enderror">
                            <p class="caption mt-1 text-muted">{{ $type === 'image' ? 'Image, max 4 MB.' : 'PDF, max 20 MB.' }} Leave empty to keep the current file.</p>
                        @else
                            <input id="field-{{ $name }}" name="{{ $name }}"
                                   type="{{ match ($type) { 'number' => 'number', 'decimal' => 'number', 'datetime' => 'datetime-local', 'date' => 'date', 'email' => 'email', 'url' => 'url', default => 'text' } }}"
                                   @if ($type === 'decimal') step="0.01" min="0" @endif
                                   @if ($type === 'number') step="1" @endif
                                   value="{{ $value }}"
                                   class="input @error($name) border-red-400 @enderror">
                        @endif

                        @if (! empty($field['help']))
                            <p class="caption mt-1 text-muted">{{ $field['help'] }}</p>
                        @endif
                        @error($name) <p class="caption mt-1 text-red-600">{{ $message }}</p> @enderror
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-8 flex flex-wrap gap-3">
            <button type="submit" class="btn rounded-xl bg-primary px-6 py-3 text-white transition hover:bg-primary-dark">
                {{ $item ? 'Save changes' : 'Create '.$config['singular'] }}
            </button>
            <a href="{{ route($config['route'].'.index') }}" class="btn rounded-xl border border-line px-6 py-3 hover:border-primary hover:text-primary">Cancel</a>
        </div>
    </form>
@endsection
