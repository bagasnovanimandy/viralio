<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Repositories\Contracts\SettingsRepositoryInterface;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Settings';

    protected static ?int $navigationSort = 20;

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    /**
     * Map of form field => [setting key, group].
     *
     * @return array<string, array{0: string, 1: string}>
     */
    protected function settingsMap(): array
    {
        return [
            'gemini_model' => ['gemini.model', 'gemini'],
            'transcription_driver' => ['transcription.driver', 'transcription'],
            'reframe_enabled' => ['reframe.enabled', 'reframe'],
            'reframe_analysis_fps' => ['reframe.analysis_fps', 'reframe'],
            'binaries_ffmpeg' => ['binaries.ffmpeg', 'binaries'],
            'binaries_ffprobe' => ['binaries.ffprobe', 'binaries'],
            'binaries_yt_dlp' => ['binaries.yt_dlp', 'binaries'],
            'storage_disk' => ['storage.disk', 'storage'],
            'clips_min_duration' => ['clips.min_duration', 'clips'],
            'clips_target_duration' => ['clips.target_duration', 'clips'],
            'clips_max_duration' => ['clips.max_duration', 'clips'],
            'clips_max_count' => ['clips.max_count', 'clips'],
            'clips_resolution' => ['clips.resolution', 'clips'],
            'subtitles_font' => ['subtitles.font', 'subtitles'],
            'subtitles_font_size' => ['subtitles.font_size', 'subtitles'],
            'subtitles_outline' => ['subtitles.outline', 'subtitles'],
            'subtitles_margin_v' => ['subtitles.margin_v', 'subtitles'],
            'queue_tries' => ['queue.tries', 'queue'],
            'queue_backoff' => ['queue.backoff', 'queue'],
            'queue_timeout' => ['queue.timeout', 'queue'],
            'cost_input_per_million' => ['cost.gemini.input_per_million', 'cost'],
            'cost_output_per_million' => ['cost.gemini.output_per_million', 'cost'],
            'cost_usd_to_idr' => ['cost.usd_to_idr', 'cost'],
        ];
    }

    public function mount(SettingsRepositoryInterface $settings): void
    {
        $data = [];

        foreach ($this->settingsMap() as $field => [$key]) {
            $data[$field] = $settings->get($key);
        }

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('AI & Transcription')
                    ->columns(2)
                    ->schema([
                        TextInput::make('gemini_model')->label('Gemini Model')->required(),
                        Select::make('transcription_driver')
                            ->label('Transcription Driver')
                            ->options(['gemini' => 'Google Gemini', 'whisper' => 'Whisper (future)'])
                            ->required(),
                    ]),
                Section::make('Vertical Reframing')
                    ->description('Crop clips to 9:16 following the active speaker. Falls back to blurred-pad when disabled or no face is found.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('reframe_enabled')
                            ->label('Speaker-aware crop')
                            ->inline(false),
                        TextInput::make('reframe_analysis_fps')
                            ->label('Analysis FPS')
                            ->numeric()
                            ->minValue(2)
                            ->maxValue(30)
                            ->helperText('Lower = faster, higher = more accurate tracking.'),
                    ]),
                Section::make('Binaries')
                    ->columns(3)
                    ->schema([
                        TextInput::make('binaries_ffmpeg')->label('FFmpeg Path')->required(),
                        TextInput::make('binaries_ffprobe')->label('FFprobe Path')->required(),
                        TextInput::make('binaries_yt_dlp')->label('yt-dlp Path')->required(),
                    ]),
                Section::make('Storage')
                    ->schema([
                        Select::make('storage_disk')
                            ->label('Storage Disk')
                            ->options(['local' => 'Local', 's3' => 'Amazon S3'])
                            ->required(),
                    ]),
                Section::make('Clips')
                    ->columns(5)
                    ->schema([
                        TextInput::make('clips_min_duration')->label('Min Duration (s)')->numeric()->required(),
                        TextInput::make('clips_target_duration')->label('Target Duration (s)')->numeric()->required(),
                        TextInput::make('clips_max_duration')->label('Max Duration (s)')->numeric()->required(),
                        TextInput::make('clips_max_count')->label('Max Clips')->numeric()->required(),
                        TextInput::make('clips_resolution')->label('Resolution')->required(),
                    ]),
                Section::make('Subtitle Style')
                    ->columns(4)
                    ->schema([
                        TextInput::make('subtitles_font')->label('Font'),
                        TextInput::make('subtitles_font_size')->label('Font Size')->numeric(),
                        TextInput::make('subtitles_outline')->label('Outline Width')->numeric(),
                        TextInput::make('subtitles_margin_v')
                            ->label('Vertical Position')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(900)
                            ->helperText('Distance from the bottom (px). Higher = subtitle sits further up. ~320 clears the Shorts UI.'),
                    ]),
                Section::make('Queue')
                    ->columns(3)
                    ->schema([
                        TextInput::make('queue_tries')->label('Retries')->numeric()->required(),
                        TextInput::make('queue_backoff')->label('Backoff (s)')->numeric()->required(),
                        TextInput::make('queue_timeout')->label('Timeout (s)')->numeric()->required(),
                    ]),
                Section::make('API Cost')
                    ->description('Gemini pricing for cost estimation. Prices are USD per 1,000,000 tokens for the configured model.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('cost_input_per_million')
                            ->label('Input $ / 1M tokens')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01'),
                        TextInput::make('cost_output_per_million')
                            ->label('Output $ / 1M tokens')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01'),
                        TextInput::make('cost_usd_to_idr')
                            ->label('USD → IDR rate')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('e.g. 16000'),
                    ]),
            ]);
    }

    public function save(SettingsRepositoryInterface $settings): void
    {
        $state = $this->form->getState();

        foreach ($this->settingsMap() as $field => [$key, $group]) {
            $settings->set($key, $state[$field] ?? null, $group);
        }

        Notification::make()->title('Settings saved.')->success()->send();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save Settings')->submit('save'),
                    ]),
                ]),
        ]);
    }
}
