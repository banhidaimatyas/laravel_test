<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    public function index() {
        // $user = User::find(1); // pk:1
        // dd(
        //     $user->posts()->get(),
        //     $user->commentedPost()->get()
        // );


        // $post = Post::find(1); // pk:1
        // dd(
        //     $post->user()->get(),
        //     $post->commenters()->get()
        // );


        // echo '<pre>';
        // foreach($post->commenters as $c){
        //     print_r($c->name);
        // }
        // echo '</pre>';


        // dd($post->comments()->with('user')->get());



        // $posts=Post::with('user')->get();
        // $users=User::with('posts')->get();
        $posts=Post::with('user')->latest()->paginate(4);
        // dd($posts);
        return view('posts.index',
        [
            'posts'=>$posts,
        ]
        );
    }
    public function create() {
        return view('posts.create');
    }

    public function store(StorePostRequest $request) {
        // dd($request);
        $request->user()->posts()->create($request->validated());
        return redirect()->route('posts.index')->with('success', 'A post sikeresen elkészült');
    }

    //egy rekord
    public function show(Post $post) {
        $post->load([
            'user',
            'comments' => fn($query) => $query->with('user')
        ]);
        // print_r($post);
        // dd($post);
        return view('posts.show', ['post' => $post]);
    }

    public function edit(Post $post) {
        // ellenőrzés

        return view('posts.edit', ['post' => $post]);
    }

    public function update(UpdatePostRequest $request, Post $post) {
        // név alapján keresi a policy
        // PostPolicy
        Gate::authorize('update', $post);

        $post->update($request->validated());

        return redirect()
        ->route('post.show',$post)
        ->with('success', 'A post sikeresen módosításra került!');
    }

    public function destroy(Post $post) {

        Gate::authorize('delete', $post);

        $post->delete();

        return redirect()->route('posts.index')->with('success', 'A post törölve!');
    }
}
