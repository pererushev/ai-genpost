<?php

namespace App\Filament\Resources\Posts;

use App\Enums\PostStatus;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\Pages\ViewPost;
use App\Jobs\RewritePostJob;
use App\Models\Post;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Посты';

    protected static ?string $modelLabel = 'Пост';

    protected static ?string $pluralModelLabel = 'Посты';

    protected static ?string $recordTitleAttribute = 'topic';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('topic')
                    ->label('Тема')
                    ->required()
                    ->maxLength(500),

                Textarea::make('content')
                    ->label('Контент')
                    ->rows(12)
                    ->columnSpanFull(),

                TextInput::make('error_message')
                    ->label('Ошибка')
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('topic')
                    ->label('Тема')
                    ->searchable()
                    ->limit(50),

                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (PostStatus $state): string => $state->label())
                    ->color(fn (PostStatus $state): string => match ($state) {
                        PostStatus::Pending => 'warning',
                        PostStatus::Generated => 'success',
                        PostStatus::Failed => 'danger',
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(collect(PostStatus::cases())->mapWithKeys(
                        fn (PostStatus $status) => [$status->value => $status->label()]
                    )),
            ])
            ->recordActions([
                static::rewriteWithAiAction(),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('rewriteWithAi')
                        ->label('Переписать с помощью AI')
                        ->icon(Heroicon::Sparkles)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => static::queueRewrite($records)),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function rewriteWithAiAction(): Action
    {
        return Action::make('rewriteWithAi')
            ->label('Переписать с помощью AI')
            ->icon(Heroicon::Sparkles)
            ->requiresConfirmation()
            ->modalHeading('Переписать пост')
            ->modalDescription('Текущий текст будет отправлен в AI для переписывания. Статус изменится на «Ожидание».')
            ->action(function (Post $record): void {
                static::queueRewrite(collect([$record]));

                Notification::make()
                    ->title('Пост поставлен в очередь на переписывание')
                    ->success()
                    ->send();
            });
    }

    protected static function queueRewrite(Collection $records): void
    {
        $records->each(function (Post $post): void {
            $post->update(['status' => PostStatus::Pending]);
            RewritePostJob::dispatch($post);
        });

        Notification::make()
            ->title('Посты поставлены в очередь')
            ->body("Обработка: {$records->count()} шт.")
            ->success()
            ->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'view' => ViewPost::route('/{record}'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
