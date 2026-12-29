<section class="mt-6">
    <h2 class="text-xl mb-3">Kommentek:</h2>

    @forelse ($post->comments as $comment)
        <div class="mb-2 bg-white ps-4 py-2">
            <p>{{$comment->user->name}} - {{$comment->created_at->format('Y.m.d H:i')}}</p>
            <p class="text-gray-700">{{$comment->body}}</p>

            @can('delete', $comment)
                <form action="{{route('comment.destroy', $comment)}}" method="post" onsubmit="return confirm('Biztosan törlöd a kommentet?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-red-600 hover:underline hover:cursor-pointer">Törlés</button>
                </form>
            @endcan
        </div>
    @empty
    <p class="text-gray-600">Még nincs komment.</p>
    @endforelse

    @auth
        <form action="{{route('comment.store', $post)}}" method="post" class="bg-white shadow rounded p-4">
        @csrf
        <div>
            <label for="body" class="block text-sm mb-2">Új komment</label>
            <textarea name="body" id="body"  class="w-full border border-gray-300 p-2"></textarea>
            @error('body')
                <p class="text-red-500">{{$message}}</p>
            @enderror
        </div>
        <div class="flex justify-end">
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-800 hover:cursor-pointer  ">Küldés</button>
        </div>
    </form>
    @else
        <p class="text-sm mt-4">Kommenteléshez <a class="text-blue-500 hover:underline" href="{{route('login')}}">jelentkezz be!</a></p>
    @endauth

</section>
