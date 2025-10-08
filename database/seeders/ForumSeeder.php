<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\ForumPost;
use App\Models\ForumComment;

class ForumSeeder extends Seeder
{
    public function run(): void
    {
        // земи го првиот корисник (admin) како автор
        $user = User::first();

        if (!$user) {
            $this->command->warn("⚠️ Нема корисници во базата, ForumSeeder е прескокнат.");
            return;
        }

        // Креирај 3 демо постови
        $posts = [
            [
                'title'   => 'Добредојдовте во форумот',
                'content' => 'Ова е првиот пост во нашиот заеднички форум. Слободно дискутирајте!',
                'status'  => 'open',
            ],
            [
                'title'   => 'Предлог: Нов паркинг систем',
                'content' => 'Што мислите за воведување на нов паркинг систем за сите станари?',
                'status'  => 'open',
            ],
            [
                'title'   => 'Состојба на лифтот',
                'content' => 'Последниве денови има проблем со лифтот. Дали уште некој има забележано?',
                'status'  => 'open',
            ],
        ];

        foreach ($posts as $data) {
            $post = ForumPost::create([
                'title'   => $data['title'],
                'content' => $data['content'],
                'status'  => $data['status'],
                'user_id' => $user->id,
            ]);

            // За секој пост додади 2 коментари
            ForumComment::create([
                'forum_post_id' => $post->id,
                'user_id'       => $user->id,
                'content'       => 'Одличен предлог! 👍',
            ]);

            ForumComment::create([
                'forum_post_id' => $post->id,
                'user_id'       => $user->id,
                'content'       => 'И јас го поддржувам ова.',
            ]);
        }
    }
}
