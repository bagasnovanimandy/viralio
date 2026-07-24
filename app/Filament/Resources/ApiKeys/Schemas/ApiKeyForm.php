<?php

declare(strict_types=1);

namespace App\Filament\Resources\ApiKeys\Schemas;

use App\Services\Gemini\GeminiKeyVerifier;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ApiKeyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('API Key')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Select::make('provider')
                            ->required()
                            ->live()
                            ->options(['gemini' => 'Google Gemini'])
                            ->default('gemini'),
                        TextInput::make('key')
                            ->label('Secret Key')
                            ->password()
                            ->revealable()
                            ->columnSpanFull()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Stored encrypted and verified against the provider before saving. Leave blank to keep the existing key.')
                            ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                // Only verify when a new key is provided for a Gemini credential.
                                if (blank($value) || ($get('provider') ?? 'gemini') !== 'gemini') {
                                    return;
                                }

                                if (! app(GeminiKeyVerifier::class)->verify((string) $value)) {
                                    $fail('This API key was rejected by Google Gemini. Please double-check it.');
                                }
                            }),
                        Toggle::make('is_active')
                            ->default(true),
                    ]),
            ]);
    }
}
