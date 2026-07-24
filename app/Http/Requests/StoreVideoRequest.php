<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\YoutubeUrl;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'youtube_url' => [
                'required',
                'string',
                'url',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! YoutubeUrl::isValid((string) $value)) {
                        $fail('The :attribute must be a valid YouTube URL.');
                    }
                },
            ],
        ];
    }
}
