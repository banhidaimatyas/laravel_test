@extends('layouts.app')
@section('content')
    <article class="bg-white shadow rounded p-4 mb-4">
        <h2 class="text-lg font-semibold">{{ $post->title }}</h2>
        <p class="text-sm">{{ $post->user->name }} - {{ $post->created_at->format('Y.m.d. H:i') }}</p>
        <p class="text-gray-700 whitespace-pre-line">{{ $post->body }}</p>

        @include('posts.partials.actions', ['post' => $post])
    </article>

    @include('posts.partials.comments', ['post' => $post])
@endsection
