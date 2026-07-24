<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Actions\Youtube\CreateUploadJobAction;
use App\DTO\YoutubeUploadRequestData;
use App\Enums\ClipStatus;
use App\Enums\YoutubeCategory;
use App\Enums\YoutubePrivacy;
use App\Models\GeneratedClip;
use App\Models\YoutubeAccount;
use App\Repositories\Contracts\YoutubeAccountRepositoryInterface;
use App\Services\Youtube\YoutubeDescriptionGenerator;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * "Upload to YouTube" modal action, shared between the Generated Clips table
 * (where the clip is the table record) and the Video → Clips tab (where the clip
 * id is passed as an action argument via mountAction). The clip is resolved from
 * whichever context invoked it.
 */
final class UploadClipToYoutubeAction
{
    public static function make(string $name = 'uploadToYoutube'): Action
    {
        return Action::make($name)
            ->label('Upload to YouTube')
            ->icon('heroicon-o-arrow-up-on-square')
            ->color('danger')
            ->visible(fn (mixed $record, array $arguments): bool => self::canUpload(self::resolveClip($record, $arguments)))
            ->fillForm(function (mixed $record, array $arguments): array {
                $clip = self::resolveClip($record, $arguments);

                return [
                    'clip_id' => $clip?->id,
                    'title' => $clip !== null ? str($clip->title)->limit(95, '')->toString() : '',
                    'category' => config('youtube.defaults.category'),
                    'privacy' => config('youtube.defaults.privacy'),
                ];
            })
            ->schema([
                Hidden::make('clip_id'),
                TextInput::make('title')
                    ->required()
                    ->maxLength(100),
                Textarea::make('description')
                    ->rows(3)
                    ->maxLength(5000)
                    ->hintAction(self::generateDescriptionAction()),
                TagsInput::make('tags')
                    ->placeholder('Add tag')
                    ->separator(','),
                Select::make('category')
                    ->options(YoutubeCategory::options())
                    ->required(),
                Select::make('privacy')
                    ->label('Privacy')
                    ->options(YoutubePrivacy::options())
                    ->required(),
                Select::make('youtube_account_id')
                    ->label('Target Channel')
                    ->options(fn (): array => app(YoutubeAccountRepositoryInterface::class)
                        ->connected()
                        ->pluck('channel_name', 'id')
                        ->all())
                    ->required(),
                DateTimePicker::make('scheduled_at')
                    ->label('Schedule Publish')
                    ->helperText('Leave empty to upload immediately.')
                    ->native(false)
                    ->seconds(false)
                    ->minDate(now()),
            ])
            ->action(function (array $data): void {
                $clip = GeneratedClip::query()->find($data['clip_id'] ?? null);
                $account = YoutubeAccount::query()->find($data['youtube_account_id'] ?? null);

                if ($clip === null || $account === null) {
                    Notification::make()->title('Clip or channel not found.')->danger()->send();

                    return;
                }

                $scheduledAt = filled($data['scheduled_at'] ?? null)
                    ? Carbon::parse((string) $data['scheduled_at'])
                    : null;

                try {
                    app(CreateUploadJobAction::class)->execute(
                        $clip,
                        $account,
                        YoutubeUploadRequestData::fromArray($data),
                        $scheduledAt,
                    );
                } catch (Throwable $e) {
                    Notification::make()->title('Upload could not be queued')->body($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()
                    ->title($scheduledAt !== null ? 'Upload scheduled.' : 'Upload queued.')
                    ->success()
                    ->send();
            });
    }

    /**
     * "Generate with AI" hint action next to the Description field.
     */
    private static function generateDescriptionAction(): Action
    {
        return Action::make('generateDescription')
            ->label('Generate with AI')
            ->icon('heroicon-m-sparkles')
            ->action(function (Get $get, Set $set): void {
                $clip = GeneratedClip::query()->find($get('clip_id'));

                if ($clip === null) {
                    Notification::make()->title('Clip not found.')->danger()->send();

                    return;
                }

                try {
                    $description = app(YoutubeDescriptionGenerator::class)->generate($clip);
                } catch (Throwable $e) {
                    Notification::make()
                        ->title('Could not generate a description')
                        ->body($e->getMessage().' Make sure your Gemini API key is set in Settings.')
                        ->danger()
                        ->send();

                    return;
                }

                $set('description', $description);

                Notification::make()->title('Description generated.')->success()->send();
            });
    }

    /**
     * Resolve the clip from an explicit `clip` argument (page/mountAction) or the
     * injected table record.
     *
     * @param  array<string, mixed>  $arguments
     */
    private static function resolveClip(mixed $record, array $arguments): ?GeneratedClip
    {
        $clipId = $arguments['clip'] ?? null;

        if (filled($clipId)) {
            return GeneratedClip::query()->find($clipId);
        }

        return $record instanceof GeneratedClip ? $record : null;
    }

    private static function canUpload(?GeneratedClip $clip): bool
    {
        return $clip !== null
            && $clip->status === ClipStatus::Completed
            && filled($clip->video_path)
            && app(YoutubeAccountRepositoryInterface::class)->connected()->isNotEmpty();
    }
}
