@extends('layouts.admin')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
    {{-- KPI infographics --}}
    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ($kpis as $i => $kpi)
            <x-kpi-card :label="$kpi['label']" :value="$kpi['value']" :icon="$kpi['icon']" :tone="$kpi['tone']"
                        :sub="$kpi['sub']" :href="route($kpi['route'])" :delay="$i * 70" />
        @endforeach
    </div>

    @isset($revenue)
        <div class="mt-4 grid grid-cols-2 gap-4 xl:grid-cols-4">
            <x-kpi-card label="Revenue today" :value="$revenue['today']" prefix="NPR " icon="banknote" tone="success"
                        sub="Paid orders today" :href="route('admin.orders.index', ['status' => 'paid'])" :delay="60" />
            <x-kpi-card label="Revenue this month" :value="$revenue['month']" prefix="NPR " icon="wallet" tone="primary"
                        sub="Paid orders this month" :spark="$revenueSpark"
                        :href="route('admin.orders.index', ['status' => 'paid'])" :delay="130" />
            <x-kpi-card label="Total revenue (paid)" :value="$revenue['total']" prefix="NPR " icon="trending-up" tone="dark"
                        sub="All time, paid only" :href="route('admin.orders.index', ['status' => 'paid'])" :delay="200" />
            <x-kpi-card label="Receipts to verify" :value="$revenue['pendingVerification']" icon="receipt" tone="accent"
                        :sub="$revenue['pendingVerification'] > 0 ? 'Manual payments waiting' : 'Nothing to verify'"
                        :href="route('admin.orders.index', ['status' => 'pending_verification'])" :delay="270" />
        </div>
    @endisset

    {{-- Charts --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="card p-5 sm:p-6 xl:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="dash-section-title">
                    <span class="dash-icon-tile bg-success/10 text-success"><x-icon name="trending-up" class="h-5 w-5" /></span>
                    Revenue — Last 14 Days
                </h2>
                <span class="chip bg-surface text-muted"><x-icon name="calendar" class="h-3.5 w-3.5" /> Daily paid total (NPR)</span>
            </div>
            <div class="mt-4">
                <x-area-chart :points="$revenueSeries" color="#16a34a" prefix="NPR "
                              empty-text="No paid orders in the last 14 days yet." />
            </div>
            <div class="mt-5 border-t border-line pt-5">
                <h3 class="dash-section-title !text-base">
                    <span class="dash-icon-tile bg-primary/10 text-primary"><x-icon name="users" class="h-5 w-5" /></span>
                    New Enrolments — Last 14 Days
                    @if ($enrolmentDelta !== 0)
                        <span class="chip {{ $enrolmentDelta > 0 ? 'bg-success/10 text-success' : 'bg-red-50 text-red-700' }}">
                            {{ $enrolmentDelta > 0 ? '+' : '' }}{{ $enrolmentDelta }} vs previous week
                        </span>
                    @endif
                </h3>
                <div class="mt-3">
                    <x-area-chart :points="$enrolmentSeries" color="#5A4BDA"
                                  empty-text="No enrolment requests in the last 14 days yet." />
                </div>
            </div>
        </section>

        <div class="space-y-6">
            <section class="card p-5 sm:p-6">
                <h2 class="dash-section-title">
                    <span class="dash-icon-tile bg-primary-light/70 text-primary-dark"><x-icon name="target" class="h-5 w-5" /></span>
                    Enrolment Status
                </h2>
                <div class="mt-5">
                    @if (! empty($statusMix))
                        <x-donut :segments="$statusMix" center-label="enrolments" :size="140" />
                    @else
                        <div class="flex items-center gap-3 rounded-2xl border border-dashed border-line bg-surface px-4 py-5">
                            <span class="dash-icon-tile bg-primary/10 text-primary"><x-icon name="clipboard" class="h-5 w-5" /></span>
                            <p class="text-sm text-muted">No enrolments yet — status mix will appear here.</p>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card p-5 sm:p-6">
                <h2 class="dash-section-title">
                    <span class="dash-icon-tile bg-secondary/10 text-secondary"><x-icon name="receipt" class="h-5 w-5" /></span>
                    Orders by Status
                </h2>
                <div class="mt-5">
                    <x-bar-chart :items="$orderBars" empty-text="No orders yet." />
                </div>
            </section>
        </div>
    </div>

    {{-- Quick actions --}}
    <section class="mt-6">
        <h2 class="dash-section-title">
            <span class="dash-icon-tile bg-accent/15 text-accent"><x-icon name="zap" class="h-5 w-5" /></span>
            Quick Actions
        </h2>
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
            @foreach ([
                ['Add Course', 'admin.courses.create', 'graduation-cap', 'primary'],
                ['Schedule Class', 'admin.live-classes.create', 'radio', 'accent'],
                ['Review Enrolments', 'admin.enrolments.index', 'clipboard', 'secondary'],
                ['Verify Receipts', 'admin.orders.index', 'receipt', 'dark'],
                ['Add Material', 'admin.materials.create', 'book-open', 'primary'],
                ['Site Settings', 'admin.settings.index', 'settings', 'secondary'],
            ] as [$label, $routeName, $icon, $tone])
                @if (\Illuminate\Support\Facades\Route::has($routeName))
                    <a href="{{ route($routeName) }}" class="card card-hover flex flex-col items-start gap-3 p-4">
                        <span class="dash-icon-tile {{ ['primary' => 'bg-primary/10 text-primary', 'accent' => 'bg-accent/15 text-accent', 'secondary' => 'bg-secondary/10 text-secondary', 'dark' => 'bg-primary-light/70 text-primary-dark'][$tone] }}">
                            <x-icon :name="$icon" class="h-5 w-5" />
                        </span>
                        <span class="text-sm font-semibold text-heading">{{ $label }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </section>

    {{-- Content overview --}}
    <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($counts as $i => $card)
            <x-kpi-card :label="$card['label']" :value="$card['value']" :icon="$card['icon']" :tone="$card['tone']"
                        :href="route($card['route'])" :delay="$i * 50" />
        @endforeach
    </div>

    <section class="card mt-6 p-5 sm:p-6">
        <div class="mb-2 flex items-center justify-between gap-3">
            <h2 class="dash-section-title">
                <span class="dash-icon-tile bg-accent/15 text-accent"><x-icon name="clipboard" class="h-5 w-5" /></span>
                Pending Enrolments
            </h2>
            <a href="{{ route('admin.enrolments.index', ['status' => 'pending']) }}" class="caption flex items-center gap-1 font-semibold text-primary underline">
                Review all <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
        </div>
        <div class="dash-feed">
            @forelse ($pendingEnrolments as $enrolment)
                <a href="{{ route('admin.enrolments.show', $enrolment) }}" class="relative flex items-start gap-3.5 py-3 pl-1">
                    <span class="z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 font-heading text-sm font-bold text-primary ring-4 ring-white">
                        {{ strtoupper(substr($enrolment->user?->name ?? '?', 0, 1)) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-heading">{{ $enrolment->user?->name }} — {{ $enrolment->course?->title }}</span>
                        <span class="caption text-muted">{{ $enrolment->user?->program?->name }}{{ $enrolment->user?->semester_number ? ' · '.\App\Models\Semester::ordinalName($enrolment->user->semester_number) : '' }} · {{ $enrolment->requested_at?->diffForHumans() }}</span>
                    </span>
                    <x-status-pill status="pending" />
                </a>
            @empty
                <div class="flex items-center gap-3 py-3 pl-1">
                    <span class="dash-icon-tile bg-success/10 text-success"><x-icon name="check-circle" class="h-5 w-5" /></span>
                    <p class="text-sm text-muted">No pending enrolment requests. All caught up.</p>
                </div>
            @endforelse
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-5 sm:p-6">
            <div class="mb-2 flex items-center justify-between gap-3">
                <h2 class="dash-section-title">
                    <span class="dash-icon-tile bg-secondary/10 text-secondary"><x-icon name="inbox" class="h-5 w-5" /></span>
                    Recent Enquiries
                </h2>
                <a href="{{ route('admin.enquiries.index') }}" class="caption flex items-center gap-1 font-semibold text-primary underline">
                    View all <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
            </div>
            <div class="dash-feed">
                @forelse ($recentEnquiries as $enquiry)
                    <a href="{{ route('admin.enquiries.show', $enquiry) }}" class="relative flex items-start gap-3.5 py-3 pl-1">
                        <span class="z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-secondary/10 text-secondary ring-4 ring-white">
                            <x-icon name="mail" class="h-4 w-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-heading">{{ $enquiry->name }}</span>
                            <span class="caption text-muted">{{ $enquiry->subject ?: ucfirst($enquiry->type) }} · {{ $enquiry->created_at->diffForHumans() }}</span>
                        </span>
                        <x-status-pill :status="$enquiry->status" />
                    </a>
                @empty
                    <div class="flex items-center gap-3 py-3 pl-1">
                        <span class="dash-icon-tile bg-surface text-muted"><x-icon name="inbox" class="h-5 w-5" /></span>
                        <p class="text-sm text-muted">No enquiries yet.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            <div class="mb-2 flex items-center justify-between gap-3">
                <h2 class="dash-section-title">
                    <span class="dash-icon-tile bg-accent/15 text-accent"><x-icon name="radio" class="h-5 w-5" /></span>
                    Upcoming Live Classes
                </h2>
                <a href="{{ route('admin.live-classes.index') }}" class="caption flex items-center gap-1 font-semibold text-primary underline">
                    Manage <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
            </div>
            <div class="dash-feed">
                @forelse ($upcomingClasses as $class)
                    <div class="relative flex items-start gap-3.5 py-3 pl-1">
                        <span class="z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent/15 text-accent ring-4 ring-white">
                            <x-icon name="video" class="h-4 w-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-heading">{{ $class->title }}</span>
                            <span class="caption text-muted">{{ $class->topic ?: 'Topic to be announced' }}</span>
                        </span>
                        <span class="chip {{ $class->starts_at ? 'bg-primary/10 text-primary' : 'bg-accent/15 text-heading' }}">
                            <x-icon name="clock" class="h-3.5 w-3.5" /> {{ $class->schedule_label }}
                        </span>
                    </div>
                @empty
                    <div class="flex items-center gap-3 py-3 pl-1">
                        <span class="dash-icon-tile bg-surface text-muted"><x-icon name="calendar" class="h-5 w-5" /></span>
                        <p class="text-sm text-muted">No live classes scheduled yet.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="mt-6 flex items-start gap-3 rounded-2xl border border-accent/40 bg-accent/10 p-5">
        <span class="dash-icon-tile bg-accent/20 text-accent"><x-icon name="shield" class="h-5 w-5" /></span>
        <p class="text-sm text-heading"><strong>Note:</strong> content edited here drives the public website.
        Fees, live-class timetable, email and teacher photo/qualifications are still
        unpublished placeholders. Meeting links entered here are private and never shown publicly.</p>
    </div>
@endsection
