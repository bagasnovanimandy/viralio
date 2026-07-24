<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\Middleware\ApplySettings;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use stdClass;
use Tests\TestCase;

class SettingsApplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_overlays_settings_onto_config(): void
    {
        $settings = app(SettingsRepositoryInterface::class);
        $settings->set('clips.max_count', 5, 'clips');
        $settings->set('clips.min_duration', 30, 'clips');

        $settings->applyToConfig();

        $this->assertSame(5, config('viralio.clips.max_count'));
        $this->assertSame(30, config('viralio.clips.min_duration'));
    }

    public function test_storage_disk_maps_to_viralio_disk(): void
    {
        $settings = app(SettingsRepositoryInterface::class);
        $settings->set('storage.disk', 's3', 'storage');

        $settings->applyToConfig();

        $this->assertSame('s3', config('viralio.disk'));
    }

    public function test_middleware_applies_settings_before_the_job_runs(): void
    {
        $settings = app(SettingsRepositoryInterface::class);
        $settings->set('clips.max_count', 7, 'clips');

        $ran = false;
        (new ApplySettings($settings))->handle(new stdClass, function () use (&$ran) {
            $ran = true;
        });

        $this->assertTrue($ran);
        $this->assertSame(7, config('viralio.clips.max_count'));
    }
}
