<footer class="bg-navy text-white">
    <div class="wrap grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <div class="flex items-center gap-2.5">
                <img loading="lazy" src="{{ asset('images/logo-white.svg') }}" alt="" width="40" height="40" class="h-10 w-10">
                <span class="font-heading text-[20px] font-bold">Aarem <span class="text-accent">Online Educational Academy</span></span>
            </div>
            <p class="mt-4 text-[15px] leading-relaxed text-white/75">
                Online tuition for Class 8–12 (SEE &amp; +2), Bachelor and Master level students
                in Nepal — BBA, BBM, BIM, BBS, MBA and MBS. Learn Smart. Achieve More. <span lang="ne">सिकाइ सजिलो, भविष्य उज्ज्वल।</span>
            </p>
            @php $socials = array_filter(['Facebook' => $siteSettings['social_facebook'] ?? '', 'Instagram' => $siteSettings['social_instagram'] ?? '', 'YouTube' => $siteSettings['social_youtube'] ?? '', 'TikTok' => $siteSettings['social_tiktok'] ?? '']); @endphp
            @if ($socials)
                <p class="mt-4 flex flex-wrap gap-4 text-[15px]">
                    @foreach ($socials as $label => $url)
                        <a class="text-white/80 hover:text-white" href="{{ $url }}" target="_blank" rel="noopener">{{ $label }}</a>
                    @endforeach
                </p>
            @else
                <p class="caption mt-4 text-white/60">Social links: placeholder</p>
            @endif
        </div>
        <nav aria-label="Quick links">
            <h3 class="h-card !text-white">Quick Links</h3>
            <ul class="mt-4 space-y-2.5 text-[15px]">
                <li><a class="text-white/80 hover:text-white" href="{{ route('home') }}">Home</a></li>
                <li><a class="text-white/80 hover:text-white" href="{{ route('about') }}">About Us</a></li>
                <li><a class="text-white/80 hover:text-white" href="{{ route('courses.index') }}">Courses</a></li>
                <li><a class="text-white/80 hover:text-white" href="{{ route('teachers.index') }}">Teachers</a></li>
                <li><a class="text-white/80 hover:text-white" href="{{ route('contact') }}">Contact</a></li>
            </ul>
        </nav>
        <nav aria-label="Programs">
            <h3 class="h-card !text-white">Programs</h3>
            <div class="mt-4 space-y-3 text-[15px]">
                @foreach ($navLevels as $level)
                    <div>
                        <a class="font-semibold text-white hover:text-accent" href="{{ route('levels.show', $level->slug) }}">{{ $level->name }}</a>
                        <p class="mt-1 leading-relaxed text-white/70">
                            @foreach ($navPrograms->where('academic_level_id', $level->id) as $program)
                                <a class="hover:text-white" href="{{ route('programs.show', $program->slug) }}">{{ $program->name }}</a>@if (! $loop->last) · @endif
                            @endforeach
                        </p>
                    </div>
                @endforeach
            </div>
        </nav>
        <div>
            <h3 class="h-card !text-white">Contact</h3>
            <ul class="mt-4 space-y-2.5 text-[15px] text-white/80">
                <li>Phone: {{ $siteSettings['contact_phone'] }}</li>
                <li>WhatsApp: <a class="hover:text-white" href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I want to enquire about a course.') }}" target="_blank" rel="noopener">Chat with us</a></li>
                <li>Email: {{ $siteSettings['contact_email'] }}</li>
                <li>Location: {{ $siteSettings['contact_location'] }}</li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/15">
        <div class="wrap flex flex-col items-center justify-between gap-3 py-5 text-[14px] text-white/70 sm:flex-row">
            <p>Copyright © {{ date('Y') }} Aarem Online Educational Academy. All rights reserved.</p>
            <p class="flex gap-5">
                <a class="hover:text-white" href="{{ route('privacy') }}">Privacy Policy</a>
                <a class="hover:text-white" href="{{ route('terms') }}">Terms and Conditions</a>
                <a class="hover:text-white" href="{{ route('refund-policy') }}">Refund Policy</a>
            </p>
        </div>
    </div>
</footer>
