<div class="flex flex-wrap items-start gap-3 border-b border-line/70 pb-3 last:border-0 last:pb-0">
    <div class="min-w-0 flex-1">
        <p class="font-semibold text-heading">{{ $class->title }}
            <span class="chip ml-1 {{ $class->state === 'live' ? 'bg-red-50 text-red-700' : 'bg-canvas text-muted' }}">{{ $class->state_label }}</span>
        </p>
        <p class="caption text-muted">
            {{ $class->when_label }}
            @if ($class->course) · {{ $class->course->title }} @endif
            @if ($class->program) · {{ $class->program->name }}@if ($class->semester) {{ $class->semester->name }}@endif @endif
            · {{ $class->teacher?->name ?? 'Teacher TBA' }}
            · {{ $class->attendance_count ?? 0 }} joined
            @if (! $class->meeting_link && $class->status === 'scheduled') · <span class="font-semibold text-red-700">⚠️ no meeting link</span> @endif
            @if ($class->status === 'cancelled' && $class->cancel_reason) · Reason: {{ $class->cancel_reason }} @endif
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.live-classes.attendance', $class) }}" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">Attendance</a>
        <a href="{{ route('admin.live-classes.edit', $class->id) }}" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">Edit</a>
        @if ($class->starts_at && $class->status === 'scheduled')
            <form method="POST" action="{{ route('admin.live-classes.duplicate-weekly', $class) }}" class="flex items-center gap-1"
                  onsubmit="return confirm('Create weekly copies of this class (same time and meeting link)?')">
                @csrf
                <select name="weeks" class="input !w-auto !py-1.5 text-xs" aria-label="Weeks to duplicate">
                    <option value="4">4 weeks</option>
                    <option value="8">8 weeks</option>
                </select>
                <button type="submit" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">Duplicate weekly</button>
            </form>
            <form method="POST" action="{{ route('admin.live-classes.cancel', $class) }}"
                  onsubmit="const r = prompt('Cancellation reason shown to enrolled students (optional):'); if (r === null) return false; this.cancel_reason.value = r; return true;">
                @csrf
                <input type="hidden" name="cancel_reason" value="">
                <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Cancel class</button>
            </form>
        @endif
    </div>
</div>
