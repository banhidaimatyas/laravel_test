<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>MyBlog</title>
    @vite('resources/css/app.css')
</head>

<body class="flex flex-col min-h-screen bg-gray-50">
    <header class="bg-white shadow">
        <nav class="max-w-6xl mx-auto">
            <div class="flex justify-between items-center h-12">
                <a href="{{ route('home') }}" class="text-xl font-bold">MyBlog</a>

                {{-- Desktop menu --}}
                <div class="hidden md:flex items-center space-x-6">
                    <a href="{{ route('home') }}" class="text-gray-700 hover:text-blue-600">Nyitó oldal</a>
                    <a href="{{ route('posts.index') }}" class="text-gray-700 hover:text-blue-600">Postok</a>


                    {{-- Bejelentkezett felhasználó / vendég --}}
                    @auth
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="text-gray-700 hover:text-blue-600 cursor-pointer">Kijelentkezés</button>
                        </form>
                        {{-- A felhasználó neve: függőleges vonallal (border-l) elválasztva a menüpontoktól --}}
                        <span class="flex items-center gap-2 border-l border-gray-300 pl-6 font-semibold text-gray-900">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            {{ auth()->user()->name }}
                        </span>
                    @else
                        <a href="{{ route('login') }}" class="text-gray-700 hover:text-blue-600">Bejelentkezés</a>
                        <a href="{{ route('register') }}" class="text-gray-700 hover:text-blue-600">Regisztráció</a>
                    @endauth
                </div>
                <label for="mobil-menu-toggle" class="md:hidden cursor-pointer">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </label>
            </div>
            <input type="checkbox" id="mobil-menu-toggle" class="hidden peer" />

            <div class="hidden peer-checked:block md:hidden space-y-2 ms-2">
                <a href="{{ route('home') }}" class="block text-gray-700 hover:text-blue-600">Nyitó oldal</a>
                <a href="{{ route('posts.index') }}" class="block text-gray-700 hover:text-blue-600">Postok</a>


                @auth

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="block text-gray-700 hover:text-blue-600 cursor-pointer">Kijelentkezés</button>
                    </form>
                    {{-- A felhasználó neve: vízszintes vonallal (border-t) elválasztva a menüpontoktól --}}
                    <span class="flex items-center gap-2 border-t border-gray-300 pt-2 font-semibold text-gray-900">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        {{ auth()->user()->name }}
                    </span>
                @else
                    <a href="{{ route('login') }}" class="block text-gray-700 hover:text-blue-600">Bejelentkezés</a>
                    <a href="{{ route('register') }}" class="block text-gray-700 hover:text-blue-600">Regisztráció</a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto mt-3">
        @if (session('success'))
            <div class="bg-green-50 border border-green-500 text-green-800 text-sm px-4 py-3 rounded mb-6">
                {{ session('success') }}
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="bg-white py-2 border-t border-gray-200">
        <span class="max-w-6xl mx-auto italic text-gray-500">2026 - MyBlog&copy;</span>
    </footer>

</body>

</html>
