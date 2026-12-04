<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CollaborationAndPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_rename_attach_and_delete_labels_without_deleting_notes(): void
    {
        $user = User::factory()->create();

        // 1. Tạo nhãn mới
        $createLabel = $this->actingAs($user)->postJson('/labels', [
            'name' => 'Project',
        ]);
        $createLabel->assertSuccessful();
        $labelId = $createLabel->json('label.id');
        $this->assertNotNull($labelId);

        // 2. Tạo ghi chú gắn kèm nhãn vừa tạo
        $createNote = $this->actingAs($user)->postJson('/notes', [
            'title' => 'Sprint Plan',
            'content' => 'Finish Docker and Feature Tests',
            'sync_labels' => '1',
            'label_ids' => [$labelId],
        ]);
        $createNote->assertSuccessful();
        $noteId = $createNote->json('note.id');

        // 3. Đổi tên nhãn
        $renameLabel = $this->actingAs($user)->putJson("/labels/{$labelId}", [
            'name' => 'FinalProject',
        ]);
        $renameLabel->assertSuccessful();

        // 4. Xóa nhãn -> ghi chú vẫn phải tồn tại
        $deleteLabel = $this->actingAs($user)->deleteJson("/labels/{$labelId}");
        $deleteLabel->assertSuccessful();

        $this->actingAs($user)
            ->get('/notes')
            ->assertOk()
            ->assertSee('Sprint Plan');

        $this->assertDatabaseHas('notes', ['id' => $noteId, 'title' => 'Sprint Plan']);
    }

    public function test_user_can_attach_and_remove_images_on_a_note(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $image1 = UploadedFile::fake()->image('diagram.png', 400, 300);
        $image2 = UploadedFile::fake()->image('mockup.jpg', 400, 300);

        // Upload nhiều ảnh khi tạo ghi chú
        $response = $this->actingAs($user)->post('/notes', [
            'title' => 'UI Mockups',
            'content' => 'Attached screenshots',
            'images' => [$image1, $image2],
        ], ['Accept' => 'application/json']);

        $response->assertSuccessful();
        $noteId = $response->json('note.id');
        $images = $response->json('note.images');
        $this->assertCount(2, $images);

        // Xóa 1 ảnh đính kèm
        $firstImageId = $images[0]['id'];
        $deleteImg = $this->actingAs($user)->deleteJson("/notes/{$noteId}/images/{$firstImageId}");
        $deleteImg->assertSuccessful();

        $this->assertDatabaseMissing('note_images', ['id' => $firstImageId]);
    }

    public function test_owner_can_share_note_enforce_permissions_and_revoke_access(): void
    {
        $owner = User::factory()->create();
        $collaborator = User::factory()->create();

        $noteRes = $this->actingAs($owner)->postJson('/notes', [
            'title' => 'Shared Architecture',
            'content' => 'Initial draft',
        ]);
        $noteId = $noteRes->json('note.id');

        // 1. Chia sẻ quyền Read-only
        $shareRes = $this->actingAs($owner)->postJson("/notes/{$noteId}/shares", [
            'email' => $collaborator->email,
            'permission' => 'read',
        ]);
        $shareRes->assertSuccessful();

        // Người nhận xem được ghi chú ở mục Shared With Me & có thông báo
        $this->actingAs($collaborator)
            ->get('/notes')
            ->assertOk()
            ->assertSee('Shared Architecture');

        // Người nhận quyền Read-only bị chặn không cho sửa
        $this->actingAs($collaborator)
            ->putJson("/notes/{$noteId}", [
                'title' => 'Unauthorized Edit',
                'content' => 'Should fail',
            ])
            ->assertForbidden();

        // Lấy ID bản ghi chia sẻ
        $sharesList = $this->actingAs($owner)->getJson("/notes/{$noteId}/shares");
        $sharesList->assertOk();
        $shareId = $sharesList->json('shares.0.id');

        // 2. Chủ sở hữu nâng quyền lên Can Edit
        $this->actingAs($owner)
            ->putJson("/notes/{$noteId}/shares/{$shareId}", [
                'permission' => 'edit',
            ])
            ->assertSuccessful();

        // Người nhận chỉnh sửa thành công
        $this->actingAs($collaborator)
            ->putJson("/notes/{$noteId}", [
                'title' => 'Collaborator Updated Title',
                'content' => 'Updated content',
            ])
            ->assertSuccessful();

        // 3. Đánh dấu đã đọc thông báo
        $this->actingAs($collaborator)
            ->postJson('/notifications/read-all')
            ->assertSuccessful();

        // 4. Thu hồi quyền chia sẻ -> người nhận không còn quyền sửa
        $this->actingAs($owner)
            ->deleteJson("/notes/{$noteId}/shares/{$shareId}")
            ->assertSuccessful();

        $this->actingAs($collaborator)
            ->putJson("/notes/{$noteId}", [
                'title' => 'After Revoke',
                'content' => 'Should be forbidden',
            ])
            ->assertNotFound();
    }

    public function test_pwa_manifest_service_worker_and_offline_script_are_present(): void
    {
        $this->assertFileExists(public_path('manifest.json'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icon.svg'));
        $this->assertFileExists(public_path('js/offline-notes.js'));

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('name', $manifest);
        $this->assertArrayHasKey('start_url', $manifest);
        $this->assertArrayHasKey('icons', $manifest);
    }
}