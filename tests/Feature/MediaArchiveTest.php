<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** GET /admin/backups/media: the files of the media disk as one ZIP archive. */
class MediaArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_download_requires_the_download_permission(): void
    {
        Storage::disk('public')->put('media/a.webp', 'a');

        $this->get(route('admin.backups.media'))->assertRedirect(route('login'));

        $this->actingAsUserWith(['backups.view']);
        $this->get(route('admin.backups.media'))->assertForbidden();

        $this->assertDatabaseMissing('activity_log', ['action' => 'media_exported']);
    }

    public function test_download_streams_a_zip_of_the_media_files_and_logs_it(): void
    {
        $files = [
            'media/a.thumb.webp' => 'thumbnail',
            'media/a.webp' => 'original',
            'media/sub/doc.pdf' => str_repeat('pdf-bytes-', 5000),
        ];
        foreach ($files as $path => $contents) {
            Storage::disk('public')->put($path, $contents);
        }
        Storage::disk('public')->put('other/private.txt', 'not a media file');
        $actor = $this->actingAsUserWith(['backups.view', 'backups.download']);

        $response = $this->get(route('admin.backups.media'))
            ->assertOk()
            ->assertDownload()
            ->assertHeader('Content-Type', 'application/zip');
        $this->assertMatchesRegularExpression('/media-\d{4}-\d{2}-\d{2}-\d{6}\.zip/', $response->headers->get('Content-Disposition'));

        $this->assertSame($files, $this->unzip($response->streamedContent()));

        $log = ActivityLog::where('action', 'media_exported')->sole();
        $this->assertSame($actor->id, $log->user_id);
        $this->assertSame([null, 3], $log->changes['files']);
    }

    public function test_an_empty_library_redirects_back_with_a_message(): void
    {
        Storage::disk('public')->put('other/private.txt', 'not a media file');
        $this->actingAsUserWith(['backups.view', 'backups.download']);

        $this->from(route('admin.backups.index'))
            ->get(route('admin.backups.media'))
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('info', 'В медиатеке нет файлов');

        $this->assertDatabaseMissing('activity_log', ['action' => 'media_exported']);
    }

    public function test_backups_page_offers_the_archive_to_downloaders_only(): void
    {
        Storage::disk('public')->put('media/a.webp', 'a');
        Media::create(['filename' => 'media/a.webp', 'size' => 1]);
        $link = 'href="'.route('admin.backups.media').'"';

        $this->actingAsUserWith(['backups.view']);
        $this->get(route('admin.backups.index'))->assertOk()->assertDontSee($link, false);

        $this->actingAsUserWith(['backups.view', 'backups.download']);
        $this->get(route('admin.backups.index'))->assertOk()->assertSee($link, false);
    }

    /** @return array<string, string> Entry name => contents, sorted by name. */
    private function unzip(string $archive): array
    {
        $path = tempnam(sys_get_temp_dir(), 'media-zip');
        file_put_contents($path, $archive);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $files[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }
        $zip->close();
        unlink($path);
        ksort($files);

        return $files;
    }
}
