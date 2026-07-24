<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\YoutubeCategory;
use App\Enums\YoutubePrivacy;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Crypt;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class YoutubeSettings extends Page
{
    protected string $view = 'filament.pages.youtube-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'YouTube';

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'YouTube Settings';

    protected static ?int $navigationSort = 4;

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    public function mount(SettingsRepositoryInterface $settings): void
    {
        $this->form->fill([
            'client_id' => $settings->get('youtube.client_id'),
            // The secret is write-only in the UI; never re-hydrate it.
            'client_secret' => null,
            'redirect_uri' => $settings->get('youtube.redirect_uri', config('youtube.redirect_uri')),
            'default_category' => $settings->get('youtube.default_category', config('youtube.defaults.category')),
            'default_privacy' => $settings->get('youtube.default_privacy', config('youtube.defaults.privacy')),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Google OAuth Client')
                    ->description('From Google Cloud Console → APIs & Services → Credentials. The redirect URI must match exactly.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('client_id')
                            ->label('Client ID')
                            ->columnSpanFull(),
                        TextInput::make('client_secret')
                            ->label('Client Secret')
                            ->password()
                            ->revealable()
                            ->columnSpanFull()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->placeholder('•••••••• (unchanged)')
                            ->helperText('Stored encrypted. Leave blank to keep the current secret.'),
                        TextInput::make('redirect_uri')
                            ->label('Redirect URI')
                            ->url()
                            ->columnSpanFull(),
                    ]),
                Section::make('Upload Defaults')
                    ->columns(2)
                    ->schema([
                        Select::make('default_category')
                            ->label('Default Category')
                            ->options(YoutubeCategory::options())
                            ->required(),
                        Select::make('default_privacy')
                            ->label('Default Privacy')
                            ->options(YoutubePrivacy::options())
                            ->required(),
                    ]),
            ]);
    }

    public function save(SettingsRepositoryInterface $settings): void
    {
        $state = $this->form->getState();

        $settings->set('youtube.client_id', $state['client_id'] ?? null, 'youtube');
        $settings->set('youtube.redirect_uri', $state['redirect_uri'] ?? null, 'youtube');
        $settings->set('youtube.default_category', $state['default_category'] ?? null, 'youtube');
        $settings->set('youtube.default_privacy', $state['default_privacy'] ?? null, 'youtube');

        // Only overwrite the secret when a new one was entered.
        if (filled($state['client_secret'] ?? null)) {
            $settings->set('youtube.client_secret', Crypt::encryptString((string) $state['client_secret']), 'youtube');
        }

        Notification::make()->title('YouTube settings saved.')->success()->send();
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
