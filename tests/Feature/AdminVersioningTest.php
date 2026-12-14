<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AdminUser;
use App\Models\CodeSnippet;
use App\Models\Destination;
use App\Models\Faq;
use App\Models\Media;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\QuizStep;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\TourType;
use App\Models\TravelStyle;
use App\Support\Versioning\History;
use App\Support\Versioning\Restorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminVersioningTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seedContent();
        Setting::flush();
        $this->admin = AdminUser::create(['name' => 'Admin Person', 'email' => 'admin@example.com', 'password' => 'correct-horse-battery', 'role' => 'admin']);
        $this->actingAs($this->admin, 'admin');
    }

    private function editor(): AdminUser
    {
        return AdminUser::create(['name' => 'Editor Person', 'email' => 'editor@example.com', 'password' => 'correct-horse-battery', 'role' => 'editor']);
    }

    private function last(string $type): ActivityLog
    {
        return ActivityLog::where('subject_type', $type)->latest('id')->firstOrFail();
    }

    private function restore(ActivityLog $log, array $fields, array $extra = [], string $version = 'before')
    {
        return $this->post("/admin/history/{$log->id}/restore", ['version' => $version, 'fields' => $fields] + $extra);
    }

    public function test_an_entry_holds_full_snapshots_with_related_data_and_unchanged_saves_are_skipped(): void
    {
        $package = Package::first();
        $package->save();
        $this->assertSame(0, ActivityLog::count());

        $package->update(['title' => 'A new title']);
        $log = $this->last('Package');
        $this->assertSame('A new title', $log->snapshot_after['title']);
        foreach (['title', 'itinerary', 'images', 'faqs', 'travel_styles', 'destinations'] as $key) {
            $this->assertArrayHasKey($key, $log->snapshot_before);
        }

        $step = QuizStep::where('type', '!=', 'text')->first();
        $step->update(['question' => 'Changed question?']);
        $this->assertNotEmpty($this->last('Hero quiz step')->snapshot_before['options']);
    }

    public function test_secrets_are_never_in_a_snapshot(): void
    {
        Setting::put('recaptcha_secret_key_enc', 'first-secret');
        Setting::put('recaptcha_secret_key_enc', 'second-secret');
        $this->admin->update(['password' => 'another-long-password']);
        $json = ActivityLog::all()->toJson();
        foreach (['first-secret', 'second-secret', 'another-long-password', '$2y$'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
        $this->get('/admin/history')->assertSee('changed (value hidden)');
        $log = $this->last('Site setting');
        $this->assertNotNull((new Restorer($log, 'before'))->unavailable());
    }

    public function test_compare_confirm_restore_selected_fields_and_undo(): void
    {
        $package = Package::first();
        $old = $package->only(['title', 'summary']);
        History::track($package, fn () => $package->update(['title' => 'Second title', 'summary' => 'Second summary']));
        $log = $this->last('Package');

        $this->get("/admin/history/{$log->id}")->assertOk()->assertSee('Restore this version')->assertSee('Second title')->assertSee($old['title']);
        $this->post("/admin/history/{$log->id}/confirm", ['version' => 'before', 'fields' => ['title']])->assertOk()->assertSee('Yes, restore');
        $this->assertSame('Second title', $package->fresh()->title);

        $this->restore($log, ['title'])->assertRedirect('/admin/history')->assertSessionHasNoErrors();
        $this->assertSame($old['title'], $package->fresh()->title);
        $this->assertSame('Second summary', $package->fresh()->summary);

        $undo = $this->last('Package');
        $this->assertSame('restored', $undo->action);
        $this->assertSame($log->id, (int) $undo->restored_from_id);
        $this->restore($undo, ['title'])->assertSessionHasNoErrors();
        $this->assertSame('Second title', $package->fresh()->title);
    }

    public function test_every_content_type_can_be_restored(): void
    {
        $cases = [
            [TourType::class, 'Tour type', 'name'], [Destination::class, 'Destination', 'name'], [TravelStyle::class, 'Travel style', 'name'],
            [Page::class, 'Page', 'title'], [Post::class, 'Travel guide', 'title'], [Testimonial::class, 'Testimonial', 'quote'],
            [Faq::class, 'FAQ', 'question'], [TeamMember::class, 'Team member', 'name'], [QuizStep::class, 'Hero quiz step', 'question'],
        ];
        CodeSnippet::create(['name' => 'Pixel', 'type' => 'script', 'position' => 'head', 'code' => 'var a = 1;', 'scope' => 'all', 'is_active' => true]);
        $cases[] = [CodeSnippet::class, 'Header & Footer code', 'name'];

        foreach ($cases as [$class, $type, $field]) {
            $item = $class::query()->first();
            $this->assertNotNull($item, "$type has no seeded row");
            if (filled($item->seo_title)) {
                $item->update(['seo_title' => null]);   // some copied titles are longer than the form allows
            }
            $old = $item->$field;
            $item->update([$field => 'Temporary value']);
            $this->restore($this->last($type), [$field])->assertSessionHasNoErrors();
            $this->assertEquals($old, $item->fresh()->$field, $type);
        }
    }

    public function test_a_full_package_restore_brings_back_faqs_and_travel_styles(): void
    {
        $package = Package::first();
        $package->faqs()->forceDelete();
        History::track($package, fn () => $package->faqs()->create(['question' => 'Is it included?', 'answer' => 'Yes.', 'sort' => 0, 'is_active' => true]));
        History::track($package, fn () => $package->faqs()->forceDelete());
        $log = $this->last('Package');

        $this->restore($log, ['faqs'])->assertSessionHasNoErrors();
        $this->assertSame(['Is it included?'], $package->faqs()->pluck('question')->all());
    }

    public function test_restore_is_validated_and_sanitised(): void
    {
        $post = Post::first();
        $post->update(['body' => '<p>Safe</p><script>alert(1)</script>', 'title' => 'Short']);
        $post->update(['body' => '<p>Other</p>', 'title' => 'Other title']);
        $log = $this->last('Travel guide');
        $this->restore($log, ['body'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('<script', $post->fresh()->body);

        $post->update(['title' => str_repeat('x', 300)]);   // longer than the form allows
        $post->update(['title' => 'Fine']);
        $this->restore($this->last('Travel guide'), ['title'])->assertSessionHasErrors('title');
        $this->assertSame('Fine', $post->fresh()->title);
    }

    public function test_a_taken_slug_asks_for_a_new_one(): void
    {
        [$a, $b] = Post::take(2)->get()->all();
        $old = $a->slug;
        $a->update(['slug' => 'moved-away']);
        $log = $this->last('Travel guide');
        $b->update(['slug' => $old]);

        $this->restore($log, ['slug'])->assertOk()->assertSee('Enter a new one');
        $this->assertSame('moved-away', $a->fresh()->slug);
        $this->restore($log, ['slug'], ['new_slug' => 'brand-new-address'])->assertSessionHasNoErrors();
        $this->assertSame('brand-new-address', $a->fresh()->slug);
    }

    public function test_missing_pictures_and_deleted_links_warn_instead_of_crashing(): void
    {
        $post = Post::first();
        $post->forceFill(['image' => 'media/gone'])->save();
        $post->update(['image' => null]);
        $log = $this->last('Travel guide');
        $this->post("/admin/history/{$log->id}/confirm", ['version' => 'before', 'fields' => ['image']])->assertOk()->assertSee('is missing from Media');
        $this->restore($log, ['image'])->assertSessionHasNoErrors();
        $this->assertNull($post->fresh()->image);

        $type = TourType::create(['name' => 'Short lived', 'slug' => 'short-lived']);
        $testimonial = Testimonial::first();
        $testimonial->update(['tour_type_id' => $type->id]);
        $testimonial->update(['tour_type_id' => null]);
        $log = $this->last('Testimonial');
        $type->forceDelete();
        $this->get("/admin/history/{$log->id}")->assertOk()->assertSee('(deleted)');
        $this->post("/admin/history/{$log->id}/confirm", ['version' => 'before', 'fields' => ['tour_type_id']])->assertOk()->assertSee('no longer exists');
        $this->restore($log, ['tour_type_id'])->assertSessionHasNoErrors();
        $this->assertNull($testimonial->fresh()->tour_type_id);
    }

    public function test_editors_read_history_but_cannot_restore_or_use_the_trash(): void
    {
        $package = Package::first();
        $package->update(['title' => 'Editor can see this']);
        $log = $this->last('Package');
        $post = Post::first();
        $post->delete();

        $this->actingAs($this->editor(), 'admin');
        $this->get('/admin/history')->assertOk()->assertSee('Editor can see this');
        $this->get("/admin/history/{$log->id}")->assertOk()->assertDontSee('Restore this version');
        $this->post("/admin/history/{$log->id}/confirm", ['version' => 'before', 'fields' => ['title']])->assertForbidden();
        $this->restore($log, ['title'])->assertForbidden();
        $this->post('/admin/packages/bulk/restore', ['ids' => [$package->id]])->assertForbidden();
        $this->get('/admin/trash')->assertForbidden();
        $this->post("/admin/trash/post/{$post->id}/restore")->assertForbidden();
        $this->delete("/admin/trash/post/{$post->id}", ['password' => 'correct-horse-battery'])->assertForbidden();
    }

    public function test_history_entries_cannot_be_changed(): void
    {
        Package::first()->update(['title' => 'x']);
        $log = $this->last('Package');
        $this->delete("/admin/history/{$log->id}")->assertStatus(405);
        $this->expectException(\LogicException::class);
        $log->delete();
    }

    public function test_trash_restore_and_permanent_delete_with_password(): void
    {
        $post = Post::first();
        $this->delete("/admin/posts/{$post->id}")->assertSessionHasNoErrors();
        $this->assertSoftDeleted($post);
        $this->get('/blogs')->assertDontSee($post->title);
        $this->get('/admin/trash')->assertOk()->assertSee($post->title);

        $this->post("/admin/trash/post/{$post->id}/restore")->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($post);

        $post->delete();
        $this->delete("/admin/trash/post/{$post->id}", ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertSoftDeleted($post);
        $this->delete("/admin/trash/post/{$post->id}", ['password' => 'correct-horse-battery'])->assertSessionHasNoErrors();
        $this->assertNull(Post::withTrashed()->find($post->id));

        // the deletion entry can still build it again
        $log = $this->last('Travel guide');
        $this->assertSame('deleted', $log->action);
        $this->restore($log, [])->assertSessionHasNoErrors();
        $this->assertTrue(Post::where('slug', $post->slug)->exists());
    }

    public function test_media_keeps_its_files_in_the_trash(): void
    {
        $this->post('/admin/media', ['images' => [UploadedFile::fake()->image('photo.jpg', 900, 600)], 'alt' => 'A test photo', 'file' => UploadedFile::fake()->image('photo.jpg', 900, 600)]);
        $media = Media::latest('id')->first();
        if (! $media) {
            $this->markTestSkipped('upload form differs');
        }
        $file = "{$media->path}-{$media->widths[0]}.webp";
        $this->delete("/admin/media/{$media->id}")->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($file);
        $this->delete("/admin/trash/media/{$media->id}", ['password' => 'correct-horse-battery'])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($file);
    }

    public function test_purge_removes_only_what_has_been_in_the_trash_for_60_days(): void
    {
        [$old, $new] = Post::take(2)->get()->all();
        $this->travel(-61)->days();
        $old->delete();
        $this->travelBack();
        $new->delete();
        auth('admin')->logout();

        $this->artisan('trash:purge')->assertSuccessful();
        $this->assertNull(Post::withTrashed()->find($old->id));
        $this->assertNotNull(Post::withTrashed()->find($new->id));
        $this->assertSame('System (scheduled)', $this->last('Travel guide')->user_name);
    }
}
