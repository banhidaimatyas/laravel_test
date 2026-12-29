<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        Post::all()->each(function (Post $post) use($users) {
            $commentCount = fake()->numberBetween(0,4);
            for ($i=0; $i < $commentCount; $i++) {
                $post->commenters()->attach($users->random(),
                ['body'=>fake()->sentence(2, true)]);
            }
        });
    }
}
