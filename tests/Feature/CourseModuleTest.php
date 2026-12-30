<?php

namespace Tests\Feature;

use App\Filament\Resources\CourseCategories\Pages\CreateCourseCategory;
use App\Filament\Resources\CourseCategories\Pages\ListCourseCategories;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Models\AppUser;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CourseModuleTest extends TestCase
{
    use RefreshDatabase;

    private string $privateKey = '';

    protected function setUp(): void
    {
        parent::setUp();

        // A throwaway key pair stands in for Google's signing keys. Windows needs an explicit config file.
        $config = tempnam(sys_get_temp_dir(), 'ssl');
        file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");
        $options = ['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $this->privateKey, null, $options);
        unlink($config);

        config(['services.firebase.project_id' => 'demo-project']);
        Http::fake(['www.googleapis.com/*' => Http::response(['kid-1' => openssl_pkey_get_details($key)['key']])]);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function firebaseToken(array $overrides = []): string
    {
        return JWT::encode(array_merge([
            'aud' => 'demo-project',
            'iss' => 'https://securetoken.google.com/demo-project',
            'sub' => 'firebase-uid-1',
            'iat' => time() - 10,
            'auth_time' => time() - 10,
            'exp' => time() + 3600,
            'email' => 'student@example.com',
            'name' => 'Student',
        ], $overrides), $this->privateKey, 'RS256', 'kid-1');
    }

    private function course(array $attributes = []): Course
    {
        $category = CourseCategory::firstOrCreate(['name' => 'Programming']);
        $course = $category->courses()->create(array_merge([
            'name' => 'Laravel Basics',
            'description' => 'Intro',
            'image' => 'course-images/a.jpg',
            'video_path' => 'course-videos/intro.mp4',
            'is_published' => true,
        ], $attributes));
        Storage::disk('local')->put('course-videos/intro.mp4', '0123456789');
        $course->lessons()->create(['title' => 'Second', 'video_url' => 'https://youtu.be/b', 'sort_order' => 2]);
        $course->lessons()->create(['title' => 'First', 'video_url' => 'https://youtu.be/a', 'sort_order' => 1]);

        return $course;
    }

    public function test_protected_endpoints_reject_guests_even_without_an_accept_header(): void
    {
        foreach (['/api/courses', '/api/courses/1', '/api/categories', '/api/auth/me'] as $url) {
            $this->get($url)->assertUnauthorized()->assertJsonStructure(['message']);
        }
    }

    public function test_firebase_login_issues_a_working_token_and_logout_revokes_it(): void
    {
        $token = $this->postJson('/api/auth/login', ['id_token' => $this->firebaseToken()])
            ->assertOk()
            ->assertJsonPath('user.email', 'student@example.com')
            ->json('token');

        $this->postJson('/api/auth/login', ['id_token' => $this->firebaseToken()])->assertOk();
        $this->assertSame(1, AppUser::count());
        $this->assertSame(1, AppUser::first()->tokens()->count());
        // The second login on the same device replaced the first token.
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();

        $token = $this->postJson('/api/auth/login', ['id_token' => $this->firebaseToken()])->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertOk();
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_bad_firebase_tokens_are_rejected(): void
    {
        $tampered = substr($this->firebaseToken(), 0, -6).'AAAAAA';

        foreach ([
            'garbage',
            $tampered,
            $this->firebaseToken(['aud' => 'other-project']),
            $this->firebaseToken(['iss' => 'https://evil.example']),
            $this->firebaseToken(['exp' => time() - 3600]),
            $this->firebaseToken(['sub' => '']),
        ] as $bad) {
            $this->postJson('/api/auth/login', ['id_token' => $bad])->assertUnauthorized();
        }

        $this->assertSame(0, AppUser::count());
    }

    public function test_course_endpoints_return_content_in_order_and_hide_drafts(): void
    {
        $course = $this->course();
        $draft = $this->course(['name' => 'Draft', 'is_published' => false]);
        $this->actingAs(AppUser::create(['firebase_uid' => 'x']), 'sanctum');

        $this->getJson('/api/categories')->assertOk()->assertJsonPath('data.0.courses_count', 1);
        $this->getJson('/api/courses')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.lessons_count', 2)
            ->assertJsonMissingPath('data.0.outline');
        $this->getJson("/api/courses/{$course->id}")->assertOk()
            ->assertJsonPath('data.outline.0.title', 'First')
            ->assertJsonPath('data.outline.0.video.type', 'external')
            ->assertJsonPath('data.video.type', 'file');
        $this->getJson("/api/courses/{$draft->id}")->assertNotFound();

        $course->category->update(['is_active' => false]);
        $this->getJson('/api/courses')->assertJsonCount(0, 'data');
    }

    public function test_video_links_are_signed_expiring_and_seekable(): void
    {
        $course = $this->course();
        $url = $course->videoPayload()['url'];

        $this->get($url)->assertOk();
        $this->get($url, ['Range' => 'bytes=0-3'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-3/10');
        $this->get("/api/media/courses/{$course->id}/video")->assertForbidden();
        $this->travel(4)->hours();
        $this->get($url)->assertForbidden();
    }

    public function test_cms_pages_create_a_category_and_a_course_with_outline(): void
    {
        $this->actingAs(User::factory()->create());
        Repeater::fake(); // predictable item keys (0, 1, ...) instead of random UUIDs

        Livewire::test(CreateCourseCategory::class)
            ->fillForm(['name' => 'Design'])
            ->call('create')
            ->assertHasNoFormErrors();
        $category = CourseCategory::sole();

        $form = [
            'name' => 'Figma',
            'course_category_id' => $category->id,
            'description' => 'Learn Figma',
            'image' => [UploadedFile::fake()->image('cover.jpg')],
            'video_url' => 'https://youtu.be/intro',
            'is_published' => true,
        ];

        // A lesson without any video must be refused.
        Livewire::test(CreateCourse::class)
            ->fillForm($form + ['lessons' => [['title' => 'No video']]])
            ->call('create')
            ->assertHasFormErrors();
        $this->assertSame(0, Course::count());

        Livewire::test(CreateCourse::class)
            ->fillForm($form + ['lessons' => [
                ['title' => 'One', 'video_url' => 'https://youtu.be/1'],
                ['title' => 'Two', 'video_path' => [UploadedFile::fake()->create('two.mp4', 20000, 'video/mp4')]],
            ]])
            ->call('create')
            ->assertHasNoFormErrors();

        $course = Course::sole();
        $this->assertSame(['One', 'Two'], $course->lessons->pluck('title')->all());
        Storage::disk('local')->assertExists($course->lessons[1]->video_path);

        Livewire::test(EditCourse::class, ['record' => $course->id])->assertOk()->call('save')->assertHasNoFormErrors();
        Livewire::test(ListCourses::class)->assertCanSeeTableRecords([$course]);
        Livewire::test(ListCourseCategories::class)->assertTableActionHidden('delete', $category);
    }
}
