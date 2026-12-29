@extends('layouts.app')

@section('content')
    <h2 class="text-2xl font-bold">Post szerkesztés</h2>
    <form action="{{route('post.update', $post)}}" method="post" class="bg-white rounded-xl shadow border border-gray-400 p-6 max-w-2xl mt-6">
        @csrf
        @method('PUT')
        <div>
            <label for="title" class="block text-sm text-gray-700 mb-1">Cím:</label>
            <input value="{{ old('title', $post->title) }}" type="text" name="title"
                class="w-full border border-gray-300 p-1 focus:outline-none focus:border-blue-500">
            @error('title')
                <p class="text-red-500 text-sm">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="body" class="block text-sm text-gray-700 mb-1">Szöveg:</label>
            <input value="{{ old('body', $post->body) }}" type="text" name="body"
                class="w-full border border-gray-300 p-1 focus:outline-none focus:border-blue-500">
            @error('body')
                <p class="text-red-500 text-sm">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-between mt-4">
            <a class="text-blue-600 hover:underline" href="{{ route('posts.index') }}">Mégse</a>
            <button class="bg-blue-600 text-white px-8 py-2 rounded-lg hover:bg-blue-700 hover:cursor-pointer" type="submit">Mentés</button>
        </div>
    </form>
@endsection
