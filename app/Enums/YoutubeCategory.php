<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Common YouTube video categoryIds. These are the globally-available ids the
 * Data API accepts on upload; kept as an enum so no raw ids leak into the UI or
 * services. Value = the string categoryId sent to YouTube.
 */
enum YoutubeCategory: string
{
    case FilmAnimation = '1';
    case AutosVehicles = '2';
    case Music = '10';
    case PetsAnimals = '15';
    case Sports = '17';
    case Gaming = '20';
    case PeopleBlogs = '22';
    case Comedy = '23';
    case Entertainment = '24';
    case NewsPolitics = '25';
    case HowtoStyle = '26';
    case Education = '27';
    case ScienceTechnology = '28';

    public function label(): string
    {
        return match ($this) {
            self::FilmAnimation => 'Film & Animation',
            self::AutosVehicles => 'Autos & Vehicles',
            self::Music => 'Music',
            self::PetsAnimals => 'Pets & Animals',
            self::Sports => 'Sports',
            self::Gaming => 'Gaming',
            self::PeopleBlogs => 'People & Blogs',
            self::Comedy => 'Comedy',
            self::Entertainment => 'Entertainment',
            self::NewsPolitics => 'News & Politics',
            self::HowtoStyle => 'Howto & Style',
            self::Education => 'Education',
            self::ScienceTechnology => 'Science & Technology',
        };
    }

    /**
     * Keys are numeric category ids; PHP stores them as int array keys.
     *
     * @return array<int|string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $category): array => [$category->value => $category->label()])
            ->all();
    }
}
