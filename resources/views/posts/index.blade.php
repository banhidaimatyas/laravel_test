@extends('layouts.app')

@section('content')
    <div class="mb-4 flex justify-between items-center">
        <h2 class="text-2xl font-bold">Postok</h2>
        @auth
            <a href="{{ route('posts.create') }}"
                class="bg-blue-600 text-white px-8 py-2 rounded-lg hover:bg-blue-700 hover:cursor-pointer">Új post</a>
        @endauth

    </div>
    @forelse ($posts as $post)
        <article class="bg-white shadow rounded p-4 mb-4">
            <h2 class="text-lg font-semibold">
                <a href="{{route('post.edit', $post)}}" class="hover:underline">{{ $post->title }}</a>

            </h2>
            <p class="text-sm">{{ $post->user->name }} - {{ $post->created_at->format('Y.m.d. H:i') }}</p>
            <p class="text-gray-700">{{ Str::limit($post->body, 100) }}</p>
            <a href="{{ route('post.show', $post) }}" class="block py-2">Tovább olvasom &rarr;</a>

            @include('posts.partials.actions', ['post' => $post])

        </article>
    @empty
        <p class="text-gray-600 italic">Nincsenek postok</p>
    @endforelse

    <div class="mt-4">
        {{ $posts->links() }}
    </div>
@endsection
