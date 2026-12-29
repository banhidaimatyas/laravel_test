@extends('layouts.app')

@section('title', 'Regisztráció')

@section('content')
    <h1 class="text-2xl font-bold mb-6">Regisztráció</h1>

    <form action="{{ route('register.store') }}" method="POST"
        class="bg-white rounded-lg shadow-sm border p-6 max-w-md space-y-5">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Név</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" autocomplete="name"
                class="w-full rounded-md border p-1 border-gray-300 shadow-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('name') border-red-500 @enderror">
            @error('name')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">E-mail cím</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email"
                class="w-full rounded-md border p-1 border-gray-300 shadow-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('email') border-red-500 @enderror">
            @error('email')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- A jelszómezőkbe szándékosan nincs old(): jelszót soha nem töltünk vissza --}}
        <div>
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Jelszó</label>
            <input type="password" name="password" id="password" autocomplete="new-password"
                class="w-full rounded-md border p-1 border-gray-300 shadow-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('password') border-red-500 @enderror">
            @error('password')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Jelszó megerősítése</label>
            <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password"
                class="w-full rounded-md border p-1 border-gray-300 shadow-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
        </div>

        <div class="flex justify-between items-center pt-2">
            <a href="{{ route('login') }}" class="text-sm text-blue-600 hover:underline">
                Már van fiókja? Bejelentkezés
            </a>
            <button type="submit"
                class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-md hover:bg-blue-700">
                Regisztráció
            </button>
        </div>
    </form>
@endsection
