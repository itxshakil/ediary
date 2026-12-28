<div class="bg-primary-50 my-12 rounded-2xl p-8 text-center dark:bg-gray-800">
    <h3 class="mb-4 text-2xl font-bold text-gray-900 dark:text-white">Start your own diary</h3>
    <p class="mx-auto mb-8 max-w-lg text-gray-600 dark:text-gray-400">Free and private, and it works offline.</p>
    @auth
        <x-button size="lg" href="/home"> Write an entry </x-button>
    @else
        <x-button size="lg" href="{{ route('register') }}"> Create account </x-button>
    @endauth
</div>
