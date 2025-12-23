<?php

namespace App\Filament\Resources\ForumPostResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Support\Facades\Auth;
use App\Models\ForumComment;
use App\Services\PushService;

class ForumCommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';
    protected static ?string $recordTitleAttribute = 'content';
    protected static ?string $title = 'Comments';

    public function form(Forms\Form $form): Forms\Form
    {
        return $form
            ->schema([
                Forms\Components\Textarea::make('content')
                    ->label('Comment')
                    ->rows(3)
                    ->required(),
            ]);
    }

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Author')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('content')
                    ->label('Content')
                    ->limit(100)
                    ->wrap(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Add Comment')

                    // 1️⃣ Automatically assign admin as author
                    ->mutateFormDataUsing(function (array $data): array {
                        if (auth()->check()) {
                            $data['user_id'] = auth()->id();
                        }
                        return $data;
                    })

                    // 2️⃣ Push notification after comment created
                    ->after(function (ForumComment $comment) {

                        $comment->loadMissing(['post', 'post.user:id', 'post.comments']);

                        $post = $comment->post;
                        if (!$post) {
                            return;
                        }

                        $adminId = Auth::id();

                        // 🎯 RECIPIENT LIST
                        $recipientIds = [];

                        // Author of the post (if not admin)
                        if ($post->user_id !== $adminId) {
                            $recipientIds[] = $post->user_id;
                        }

                        // Previous commenters (except admin)
                        $otherCommenters = $post->comments()
                            ->where('user_id', '!=', $adminId)
                            ->distinct()
                            ->pluck('user_id')
                            ->toArray();

                        $recipientIds = array_unique(array_merge($recipientIds, $otherCommenters));

                        if (empty($recipientIds)) {
                            return;
                        }

                        // 🚀 SEND PUSH
                        try {
                            PushService::push()
                                ->toUsers($recipientIds)
                                ->title('💬 Нов коментар')
                                ->body("Има нов коментар на постот: {$post->title}")
                                ->route("/forum/{$post->id}")
                                ->data([
                                    'type'       => 'forum_comment_created',
                                    'post_id'    => $post->id,
                                    'comment_id' => $comment->id,
                                ])
                                ->send();
                        } catch (\Throwable $e) {
                            \Log::error('Forum Comment Push Failed (Filament): ', [
                                'error' => $e->getMessage(),
                                'post_id' => $post->id ?? null,
                            ]);
                        }
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->label('Delete')
                    ->requiresConfirmation(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
