@extends('layouts.app')

@section('title', 'Bejelentkezés')

@section('content')
    <h1 class="text-2xl font-bold mb-6">Bejelentkezés</h1>

    <form action="{{ route('login.store') }}" method="POST"
        class="bg-white rounded-lg shadow-sm border p-6 max-w-md space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">E-mail cím</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email" autofocus
                class="w-full rounded-md border p-1 border-gray-300 shadow-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('email') border-red-500 @enderror">
            @error('email')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Jelszó</label>
            <input type="password" name="password" id="password" autocomplete="current-password"
                class="w-full rounded-md border p-1 border-gray-300 shadow-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('password') border-red-500 @enderror">
            @error('password')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-2">
            <input type="checkbox" name="remember" id="remember" class="rounded border-gray-300">
            <label for="remember" class="text-sm text-gray-700">Emlékezzen rám</label>
        </div>

        <div class="flex justify-between items-center pt-2">
            <a href="{{ route('register') }}" class="text-sm text-blue-600 hover:underline">
                Nincs még fiókja? Regisztráció
            </a>
            <button type="submit"
                class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-md hover:bg-blue-700">
                Bejelentkezés
            </button>
        </div>
    </form>
@endsection
