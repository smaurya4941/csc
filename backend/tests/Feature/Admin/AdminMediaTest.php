<?php

namespace Tests\Feature\Admin;

use App\Models\MediaAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AdminMediaTest extends ManagementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function upload(UploadedFile $file, array $extra = ['alt_text' => 'A picture'])
    {
        return $this->post('/api/admin/media', ['file' => $file] + $extra, ['Accept' => 'application/json']);
    }

    public function test_upload_stores_a_generated_path_and_reports_real_metadata(): void
    {
        $response = $this->upload(UploadedFile::fake()->image('../../evil-name.png', 40, 20))->assertCreated()
            ->assertJsonPath('data.mime_type', 'image/png')->assertJsonPath('data.width', 40)->assertJsonPath('data.height', 20)
            ->assertJsonPath('data.alt_text', 'A picture');

        $asset = MediaAsset::find($response->json('data.id'));
        $this->assertMatchesRegularExpression('#^media/\d{4}/\d{2}/[0-9a-f-]{36}\.png$#', $asset->path);
        Storage::disk('public')->assertExists($asset->path);
        $this->assertStringNotContainsString('evil', $asset->path);
        $this->assertStringContainsString($asset->path, $response->json('data.url'));
    }

    public function test_upload_validation(): void
    {
        $this->upload(UploadedFile::fake()->image('a.jpg'), [])->assertJsonValidationErrors('alt_text');
        $this->upload(UploadedFile::fake()->image('a.jpg'), ['alt_text' => str_repeat('x', 201)])->assertJsonValidationErrors('alt_text');
        $this->upload(UploadedFile::fake()->image('big.jpg')->size(3000))->assertJsonValidationErrors('file');
        $this->upload(UploadedFile::fake()->image('wide.png', 5000, 10))->assertJsonValidationErrors('file');
        $this->upload(UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'))->assertJsonValidationErrors('file');
        $this->upload(UploadedFile::fake()->createWithContent('shell.png', '<?php echo 1;'))->assertJsonValidationErrors('file');
        $this->upload(UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'))->assertJsonValidationErrors('file');
        $this->post('/api/admin/media', ['alt_text' => 'x'], ['Accept' => 'application/json'])->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('media_assets', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_client_cannot_choose_destination(): void
    {
        $this->upload(UploadedFile::fake()->image('a.jpg'), ['alt_text' => 'x', 'path' => '../../public/x.php'])->assertJsonValidationErrors('path');
    }

    public function test_update_alt_text_only_and_list_search(): void
    {
        $id = $this->upload(UploadedFile::fake()->image('a.jpg'))->json('data.id');

        $this->patchJson("/api/admin/media/$id", ['alt_text' => 'New alt'])->assertOk()->assertJsonPath('data.alt_text', 'New alt');
        $this->patchJson("/api/admin/media/$id", ['alt_text' => 'x', 'path' => 'elsewhere'])->assertJsonValidationErrors('path');
        $this->getJson('/api/admin/media?q=new')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/media?q=zzz')->assertJsonPath('meta.total', 0);
        $this->getJson("/api/admin/media/$id")->assertOk();
    }

    public function test_referenced_images_cannot_be_deleted_but_free_ones_are_removed_from_disk(): void
    {
        $used = $this->upload(UploadedFile::fake()->image('used.png'))->json('data');
        $free = $this->upload(UploadedFile::fake()->image('free.png'))->json('data');
        $this->category(['image_id' => $used['id']]);

        $this->deleteJson("/api/admin/media/{$used['id']}")->assertConflict()->assertJsonPath('code', 'has_dependencies');
        $this->assertDatabaseHas('media_assets', ['id' => $used['id']]);

        $path = MediaAsset::find($free['id'])->path;
        $this->deleteJson("/api/admin/media/{$free['id']}")->assertNoContent();
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('media_assets', ['id' => $free['id']]);
    }

    public function test_settings_and_blog_references_also_block_deletion(): void
    {
        $logo = $this->upload(UploadedFile::fake()->image('l.png'))->json('data.id');
        $cover = $this->upload(UploadedFile::fake()->image('c.jpg'))->json('data.id');
        $this->patchJson('/api/admin/settings', ['logo_id' => $logo])->assertOk();
        $this->postJson('/api/admin/blogs', ['title' => 'Title', 'slug' => 't', 'excerpt' => 'e', 'content' => 'c', 'author_name' => 'a', 'featured_image_id' => $cover])->assertCreated();

        $this->deleteJson("/api/admin/media/$logo")->assertConflict();
        $this->deleteJson("/api/admin/media/$cover")->assertConflict();
    }
}
