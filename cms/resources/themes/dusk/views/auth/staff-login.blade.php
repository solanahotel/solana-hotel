<x-app-layout>
    @push('title', __('Staff Login'))

    <div class="col-span-12 md:col-span-5 md:col-start-4 min-h-[250px] bg-gray-900/50 rounded-xl flex flex-col py-6 px-8 text-white">
        <h2 class="text-2xl">Staff Login</h2>
        <p class="text-sm text-gray-400 mt-1">Password login for staff/admin. Players log in with their wallet.</p>

        <form action="{{ route('login') }}" method="POST" class="mt-2">
            @csrf

            <input type="text" placeholder="Enter your username" name="username" class="relative py-2 rounded-md mt-3 text-black w-full">
            <input type="password" placeholder="Enter your password" name="password" class="relative py-2 rounded-md mt-3 text-black w-full">

            <x-site-captchas />

            <div class="mt-4 flex gap-4">
                <button type="submit" class="py-2 px-4 text-white bg-yellow-500 border-2 border-yellow-300 w-full rounded-md transition duration-300 ease-in-out hover:scale-[102%]">Login</button>
                <a href="{{ route('welcome') }}" class="w-full">
                    <button type="button" class="py-2 px-4 text-white bg-gray-700 border-2 border-gray-600 w-full rounded-md transition duration-300 ease-in-out hover:scale-[102%]">Back</button>
                </a>
            </div>

            @if ($errors->any())
                <div class="mt-3 text-sm text-red-400">{{ $errors->first() }}</div>
            @endif
        </form>
    </div>
</x-app-layout>
