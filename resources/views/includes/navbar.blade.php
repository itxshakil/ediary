@inject('navigation', App\Support\Navigation::class)

<nav class="navbar-glass sticky top-0 z-40 px-4 sm:px-6 lg:px-8" aria-label="Main">
    <div class="relative mx-auto flex h-16 max-w-7xl items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-6">
            <a
                href="{{ url('/') }}"
                class="flex min-h-11 shrink-0 items-center text-xl font-bold text-gray-900 dark:text-white"
            >
                {{ config('app.name', 'Ediary') }}
            </a>
            <div class="hidden items-center gap-1 sm:flex">
                @foreach (auth()->check() ? collect($navigation->journal())->reject(fn ($item) => $item['key'] === 'write') : $navigation->site() as $item)
                    <a
                        href="{{ $item['url'] }}"
                        @class([
                            'relative isolate rounded-full px-3 py-2 text-sm font-medium transition-colors',
                            'text-primary-700 dark:text-primary-300' => $item['active'],
                            'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white' => ! $item['active'],
                        ])
                        @if ($item['active']) aria-current="page" @endif
                    >
                        @if ($item['active'])
                            <span class="nav-pill" aria-hidden="true"></span>
                        @endif
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
        @auth
            <form action="{{ route('search') }}" method="get" role="search" class="ml-auto hidden md:block">
                <label for="search" class="sr-only">Search people</label>
                <x-form.input
                    id="search"
                    placeholder="Search people…"
                    class="search-expand"
                    type="search"
                    name="q"
                    value="{{ request()->routeIs('search') ? request('q') : '' }}"
                    autocomplete="off"
                    required
                />
            </form>
            <x-button
                variant="ghost"
                size="icon"
                href="{{ route('search') }}"
                class="ml-auto md:hidden"
                aria-label="Search people"
            >
                <x-icon name="search" />
            </x-button>
        @endauth
        @php
            $user = Auth::user();
        @endphp

        <div class="flex shrink-0 items-center">
            @guest
                <!-- Guest View -->
                <div class="flex items-center gap-2">
                    <x-button variant="secondary" size="sm" href="{{ route('login') }}">Log in</x-button>
                    <x-button size="sm" href="{{ route('register') }}">Sign up</x-button>
                </div>

            @endguest

            @auth
                {{-- A native popover: Esc, outside clicks and focus handling come from the browser. --}}
                <button
                    type="button"
                    popovertarget="account-menu"
                    class="account-button press flex size-11 cursor-pointer overflow-hidden rounded-full ring-1 ring-black/5 dark:ring-white/10"
                    aria-label="Account menu"
                >
                    <img src="{{ $user->profile->image }}" alt="" class="h-full w-full object-cover" />
                </button>

                <div id="account-menu" class="nav-dropdown" popover>
                    @if (! $user->email_verified_at)
                        <a href="{{ route('verification.notice') }}"
                            ><x-icon name="warning" class="size-5 text-amber-600 dark:text-amber-400" /> Verify your
                            email</a>
                    @endif

                    @if (($requests = $user->profile->followRequests()->count()) > 0)
                        <a href="{{ route('profile.show', $user) }}#follow-requests"><x-icon name="people" /> Follow requests ({{ $requests }})</a>
                    @endif

                    <a href="{{ route('profile.show', $user) }}"><x-icon name="user" /> My profile</a>
                    <a href="{{ url('/settings') }}"><x-icon name="target" /> Settings</a>
                    <form method="POST" action="{{ route('logout') }}" data-logout>
                        @csrf
                        <button><x-icon name="arrow-right" /> Log out</button>
                    </form>
                </div>
            @endauth
        </div>
    </div>
</nav>
