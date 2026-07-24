<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\UploadStatus;
use App\Enums\YoutubeAccountStatus;
use App\Enums\YoutubeCategory;
use App\Enums\YoutubePrivacy;
use PHPUnit\Framework\TestCase;

class YoutubeEnumsTest extends TestCase
{
    public function test_upload_status_active_and_terminal(): void
    {
        $this->assertSame(
            [UploadStatus::Waiting, UploadStatus::Uploading, UploadStatus::Processing],
            UploadStatus::active(),
        );

        $this->assertTrue(UploadStatus::Published->isTerminal());
        $this->assertTrue(UploadStatus::Failed->isTerminal());
        $this->assertFalse(UploadStatus::Uploading->isTerminal());
    }

    public function test_upload_status_colors_cover_every_case(): void
    {
        foreach (UploadStatus::cases() as $case) {
            $this->assertNotEmpty($case->color());
            $this->assertNotEmpty($case->label());
        }

        $this->assertSame('success', UploadStatus::Published->color());
        $this->assertSame('danger', UploadStatus::Failed->color());
    }

    public function test_account_status_can_upload(): void
    {
        $this->assertTrue(YoutubeAccountStatus::Connected->canUpload());
        $this->assertTrue(YoutubeAccountStatus::Expired->canUpload());
        $this->assertFalse(YoutubeAccountStatus::ReconnectRequired->canUpload());
        $this->assertFalse(YoutubeAccountStatus::Revoked->canUpload());
    }

    public function test_options_are_keyed_by_value(): void
    {
        $this->assertArrayHasKey('published', UploadStatus::options());
        $this->assertArrayHasKey('private', YoutubePrivacy::options());
        // Category ids are numeric strings (PHP stores them as int keys).
        $this->assertArrayHasKey(22, YoutubeCategory::options());
        $this->assertSame('People & Blogs', YoutubeCategory::options()[22]);
    }
}
