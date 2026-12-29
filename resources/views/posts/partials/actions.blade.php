@can('update', $post)
                <div class="flex gap-4 text-sm">
                    <a href="{{route('post.edit', $post)}}" class="text-blue-600 hover:underline">Szerkesztés</a>
                    <form action="{{route('post.destroy', $post)}}" method="post"
                        onsubmit="return confirm('Biztosan törölni akarod?')">
                        @csrf
                        @method('DELETE')

                        <button class="text-red-600 hover:underline" type="submit">Törlés</button>
                    </form>
                </div>
            @endcan
