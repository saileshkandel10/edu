<header class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur" x-data="{ mobile: false, openMenu: null }"
        @keydown.escape.window="openMenu = null; mobile = false">
    <div class="wrap flex h-[72px] items-center justify-between gap-4">
        <x-logo />
        <nav class="hidden items-center gap-1 lg:flex" aria-label="Primary">
            <a href="{{ route('home') }}" class="nav-link rounded-lg px-3 py-2 text-heading hover:bg-canvas hover:text-primary">Home</a>

            {{-- Courses dropdown --}}
            <div class="relative" @mouseenter="openMenu = 'courses'" @mouseleave="openMenu = null">
                <button type="button" class="nav-link flex items-center gap-1 rounded-lg px-3 py-2 text-heading hover:bg-canvas hover:text-primary"
                        :aria-expanded="openMenu === 'courses'" aria-haspopup="true"
                        @click="openMenu = openMenu === 'courses' ? null : 'courses'">
                    Courses <span aria-hidden="true">▾</span>
                </button>
                <div x-show="openMenu === 'courses'" x-cloak x-transition.opacity
                     class="absolute left-0 top-full w-[340px] rounded-2xl border border-line bg-white p-2 shadow-xl">
                    @foreach ($navLevels as $level)
                        <a href="{{ route('courses.index', ['level' => $level->slug]) }}"
                           class="flex items-start gap-3 rounded-xl px-3 py-2.5 hover:bg-canvas">
                            <span aria-hidden="true">{{ $level->icon }}</span>
                            <span><span class="nav-link block text-heading">{{ $level->name }}</span>
                            <span class="caption block text-muted">{{ $level->range_label }}</span></span>
                        </a>
                    @endforeach
                    <div class="my-1 border-t border-line"></div>
                    <p class="caption px-3 pt-1 font-semibold uppercase tracking-wide text-muted">Programs</p>
                    <div class="grid grid-cols-2">
                        @foreach ($navPrograms as $program)
                            <a href="{{ route('programs.show', $program->slug) }}"
                               class="nav-link rounded-xl px-3 py-2 text-heading hover:bg-canvas">{{ $program->icon }} {{ $program->name }}</a>
                        @endforeach
                    </div>
                    <a href="{{ route('courses.index') }}" class="nav-link block rounded-xl px-3 py-2.5 text-primary hover:bg-canvas">View all courses →</a>
                </div>
            </div>

            {{-- Programs dropdown (grouped by level: School & +2 / Bachelor / Master) --}}
            <div class="relative" @mouseenter="openMenu = 'programs'" @mouseleave="openMenu = null">
                <button type="button" class="nav-link flex items-center gap-1 rounded-lg px-3 py-2 text-heading hover:bg-canvas hover:text-primary"
                        :aria-expanded="openMenu === 'programs'" aria-haspopup="true"
                        @click="openMenu = openMenu === 'programs' ? null : 'programs'">
                    Programs <span aria-hidden="true">▾</span>
                </button>
                <div x-show="openMenu === 'programs'" x-cloak x-transition.opacity
                     class="absolute left-0 top-full w-[320px] rounded-2xl border border-line bg-white p-2 shadow-xl">
                    @foreach ($navLevels as $level)
                        <p class="caption px-3 pb-1 pt-2 font-semibold uppercase tracking-wide text-muted">{{ $level->name }}</p>
                        @foreach ($navPrograms->where('academic_level_id', $level->id) as $program)
                            <a href="{{ route('programs.show', $program->slug) }}"
                               class="flex items-start gap-3 rounded-xl px-3 py-2 hover:bg-canvas">
                                <span aria-hidden="true">{{ $program->icon }}</span>
                                <span class="nav-link block text-heading">{{ $program->name }}</span>
                            </a>
                        @endforeach
                    @endforeach
                </div>
            </div>

            <a href="{{ route('materials') }}" class="nav-link rounded-lg px-3 py-2 text-heading hover:bg-canvas hover:text-primary">Study Materials</a>
            <a href="{{ route('about') }}" class="nav-link rounded-lg px-3 py-2 text-heading hover:bg-canvas hover:text-primary">About Us</a>
            <a href="{{ route('contact') }}" class="nav-link rounded-lg px-3 py-2 text-heading hover:bg-canvas hover:text-primary">Contact</a>
        </nav>

        <div class="hidden items-center gap-2 lg:flex">
            @guest
                <a href="{{ route('login') }}" class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary">Login</a>
                <a href="{{ route('register') }}" class="btn rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">Get Started</a>
            @else
                <div class="relative" @mouseenter="openMenu = 'account'" @mouseleave="openMenu = null">
                    <button type="button" class="btn flex items-center gap-2 rounded-xl bg-navy px-4 py-2.5 text-white"
                            :aria-expanded="openMenu === 'account'" aria-haspopup="true"
                            @click="openMenu = openMenu === 'account' ? null : 'account'">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-accent text-xs font-bold text-heading">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        {{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }} <span aria-hidden="true">▾</span>
                    </button>
                    <div x-show="openMenu === 'account'" x-cloak x-transition.opacity
                         class="absolute right-0 top-full w-56 rounded-2xl border border-line bg-white p-2 shadow-xl">
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">Admin Panel</a>
                        @elseif (auth()->user()->isTeacher())
                            <a href="{{ route('teacher.dashboard') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">Teacher Dashboard</a>
                            <a href="{{ route('teacher.courses.index') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">My Courses</a>
                            <a href="{{ route('teacher.live-classes.index') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">🔴 Live Classes</a>
                            <a href="{{ route('teacher.earnings') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">Earnings</a>
                            <a href="{{ route('teacher.profile.edit') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">Profile</a>
                        @else
                            <a href="{{ route('dashboard') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">Dashboard</a>
                            <a href="{{ route('my-courses') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">My Courses</a>
                            <a href="{{ route('live-classes.index') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">🔴 Live Classes</a>
                            <a href="{{ route('orders.index') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">Payment History</a>
                            <a href="{{ route('profile.edit') }}" class="nav-link block rounded-xl px-3 py-2.5 text-heading hover:bg-canvas">Profile</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-link block w-full rounded-xl px-3 py-2.5 text-left text-heading hover:bg-canvas">Logout</button>
                        </form>
                    </div>
                </div>
            @endguest
        </div>

        <button type="button" class="rounded-xl border border-line p-2.5 lg:hidden" @click="mobile = !mobile"
                :aria-expanded="mobile" aria-label="Toggle menu">
            <span x-show="!mobile" aria-hidden="true">☰</span><span x-show="mobile" x-cloak aria-hidden="true">✕</span>
        </button>
    </div>

    {{-- Mobile menu --}}
    <nav x-show="mobile" x-cloak class="border-t border-line bg-white lg:hidden" aria-label="Mobile"
         x-data="{ programsOpen: false, coursesOpen: false }">
        <div class="wrap space-y-1 py-4">
            <a href="{{ route('home') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Home</a>
            <button type="button" class="nav-link flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-heading hover:bg-canvas"
                    @click="coursesOpen = !coursesOpen" :aria-expanded="coursesOpen">Courses <span aria-hidden="true">▾</span></button>
            <div x-show="coursesOpen" x-cloak class="ml-3 border-l border-line pl-3">
                @foreach ($navLevels as $level)
                    <a href="{{ route('courses.index', ['level' => $level->slug]) }}" class="nav-link block rounded-lg px-3 py-2 text-heading hover:bg-canvas">{{ $level->name }} — {{ $level->range_label }}</a>
                @endforeach
                <a href="{{ route('courses.index') }}" class="nav-link block rounded-lg px-3 py-2 text-primary">View all courses</a>
            </div>
            <button type="button" class="nav-link flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-heading hover:bg-canvas"
                    @click="programsOpen = !programsOpen" :aria-expanded="programsOpen">Programs <span aria-hidden="true">▾</span></button>
            <div x-show="programsOpen" x-cloak class="ml-3 border-l border-line pl-3">
                @foreach ($navLevels as $level)
                    <p class="caption px-3 pb-1 pt-2 font-semibold uppercase tracking-wide text-muted">{{ $level->name }}</p>
                    @foreach ($navPrograms->where('academic_level_id', $level->id) as $program)
                        <a href="{{ route('programs.show', $program->slug) }}" class="nav-link block rounded-lg px-3 py-2 text-heading hover:bg-canvas">{{ $program->icon }} {{ $program->name }}</a>
                    @endforeach
                @endforeach
            </div>
            <a href="{{ route('materials') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Study Materials</a>
            <a href="{{ route('about') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">About Us</a>
            <a href="{{ route('contact') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Contact</a>
            @guest
                <div class="flex gap-2 pt-3">
                    <a href="{{ route('login') }}" class="btn flex-1 rounded-xl border border-line px-4 py-3 text-center text-heading">Login</a>
                    <a href="{{ route('register') }}" class="btn flex-1 rounded-xl bg-primary px-4 py-3 text-center text-white">Get Started</a>
                </div>
            @else
                <div class="border-t border-line pt-3">
                    <p class="caption px-3 font-semibold uppercase tracking-wide text-muted">{{ auth()->user()->name }}</p>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Admin Panel</a>
                    @elseif (auth()->user()->isTeacher())
                        <a href="{{ route('teacher.dashboard') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Teacher Dashboard</a>
                        <a href="{{ route('teacher.courses.index') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">My Courses</a>
                        <a href="{{ route('teacher.live-classes.index') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">🔴 Live Classes</a>
                        <a href="{{ route('teacher.earnings') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Earnings</a>
                        <a href="{{ route('teacher.profile.edit') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Profile</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Dashboard</a>
                        <a href="{{ route('my-courses') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">My Courses</a>
                        <a href="{{ route('live-classes.index') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">🔴 Live Classes</a>
                        <a href="{{ route('orders.index') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Payment History</a>
                        <a href="{{ route('profile.edit') }}" class="nav-link block rounded-lg px-3 py-2.5 text-heading hover:bg-canvas">Profile</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-link block w-full rounded-lg px-3 py-2.5 text-left text-heading hover:bg-canvas">Logout</button>
                    </form>
                </div>
            @endguest
        </div>
    </nav>
</header>
