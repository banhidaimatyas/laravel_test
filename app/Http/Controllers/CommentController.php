<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Post $post) {
        // dd($request, $post);
        $request->user()->commentedPost()->attach($post, $request->validated());
        return redirect()->route('post.show', $post)->with('success', 'A komment elküldve!');

    }

    public function destroy(Comment $comment) {
        Gate::authorize('delete', $comment);
        $comment->delete();
        return redirect()
            ->route('post.show', $comment->post_id)
            ->with('success', 'A komment sikeresen törölve');
    }
}
