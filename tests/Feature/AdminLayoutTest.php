<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_in_the_bulk_bar_filters_cannot_break_out_of_the_attribute(): void
    {
        $this->actingAsUserWith(['users.view', 'users.edit']);
        $payload = "x'><img src=x onerror=alert(1)>";
        // A user matching the search, so that the list and its bulk bar render.
        User::factory()->create(['name' => $payload]);

        $response = $this->get(route('admin.users.index', ['search' => $payload]))->assertOk();

        $response->assertSee('data-filters=', false);
        $response->assertDontSee($payload, false);
        $response->assertDontSee('<img src=x', false);
    }

    public function test_command_palette_offers_only_permitted_sections_and_actions(): void
    {
        $this->actingAsUserWith(['users.view', 'users.create']);

        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

        $labels = array_column($this->commands($html), 'label');
        $this->assertContains('Пользователи', $labels);
        $this->assertContains('Создать пользователя', $labels);
        $this->assertContains('Мой профиль', $labels);
        $this->assertNotContains('Настройки', $labels);
        $this->assertNotContains('Создать роль', $labels);
        $this->assertNotContains('Загрузить файлы', $labels);
    }

    public function test_replacing_a_file_can_be_polled_without_the_upload_permission(): void
    {
        Storage::fake('public');
        $this->actingAsUserWith(['media.view', 'media.edit']);

        $response = $this->get(route('admin.media.index'))->assertOk();

        $response->assertSee('name="media-poll-url"', false);
        $response->assertDontSee('name="media-upload-url"', false);
    }

    public function test_an_open_file_is_not_carried_into_the_next_search(): void
    {
        Storage::fake('public');
        $this->actingAsUserWith(['media.view']);
        Storage::disk('public')->put('media/photo.webp', 'img');
        $media = Media::create([
            'filename' => 'media/photo.webp',
            'original_name' => 'photo.webp',
            'mime_type' => 'image/webp',
            'type' => 'image',
            'size' => 3,
        ]);

        $this->get(route('admin.media.index', ['file' => $media->id]))
            ->assertOk()
            ->assertDontSee('name="file" value=', false);
    }

    /** @return list<array{label: string}> */
    private function commands(string $html): array
    {
        $this->assertSame(1, preg_match('/<meta name="search-commands" content="([^"]*)"/', $html, $match));

        return json_decode(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5), true);
    }
}
