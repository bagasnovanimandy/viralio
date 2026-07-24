<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class ApiKey extends Model
{
    protected $fillable = [
        'name',
        'provider',
        'key',
        'meta',
        'is_active',
        'last_used_at',
        'usage_count',
        'prompt_tokens',
        'completion_tokens',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
            'usage_count' => 'integer',
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
        ];
    }

    /**
     * Transparently encrypt the stored key at rest.
     *
     * @return Attribute<?string, ?string>
     */
    protected function key(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => filled($value) ? Crypt::decryptString($value) : null,
            set: fn (?string $value): ?string => filled($value) ? Crypt::encryptString($value) : null,
        );
    }

    public function masked(): string
    {
        $value = $this->key;

        if (blank($value)) {
            return '—';
        }

        return str($value)->limit(4, '')->append(str_repeat('•', 8))->toString();
    }
}
