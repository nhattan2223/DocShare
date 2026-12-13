<?php

namespace Tests\Feature;

use App\Models\{Course, Subject, University, User};
use App\Services\StorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DocumentUploadTargetTest extends TestCase
{
    public function test_typed_names_are_resolved_within_the_selected_school(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null]);
        (require database_path('migrations/2026_01_01_000001_create_docshare_tables.php'))->up();
        Queue::fake();
        $this->mock(StorageService::class)->shouldReceive('put')->times(3);
        $user = User::create(['name' => 'Test', 'email' => 'test@example.test', 'role' => 'user',
            'status' => 'active', 'email_verified_at' => now()]);
        $school = University::create(['name' => 'Trường A']);
        $other = University::create(['name' => 'Trường B']);
        $subject = Subject::create(['name' => 'Toán']);
        $course = Course::create(['name' => 'Đại số', 'university_id' => $school->id, 'subject_id' => $subject->id]);

        $this->actingAs($user)->get(route('documents.create'))->assertOk()
            ->assertSee('aria-controls="university-options"', false)->assertSee('aria-controls="course-options"', false)
            ->assertSee('Chọn lại từ danh sách')
            ->assertDontSee('Học phần chưa có');
        $this->getJson(route('ajax.courses', $school))->assertJsonPath('0.name', $course->name);
        $this->getJson(route('ajax.courses', $other))->assertExactJson([]);

        foreach ([
            [$school->name, $school->id, $course->id, 'approved'],
            [$other->name, $other->id, null, 'pending'],
            ['Trường mới', null, null, 'pending'],
        ] as [$name, $schoolId, $courseId, $status]) {
            $this->post(route('documents.store'), [
                'university_name' => $name, 'course_name' => ' Đại  số ', 'title' => $name,
                'file' => UploadedFile::fake()->createWithContent('baitap.pdf', "%PDF-1.4\n$name"),
            ])->assertSessionHasNoErrors()->assertRedirect(route('documents.mine'));
            $this->assertDatabaseHas('documents', ['title' => $name, 'university_id' => $schoolId,
                'course_id' => $courseId, 'status' => $status, 'custom_course_name' => $courseId ? null : 'Đại số',
                'custom_university_name' => $schoolId ? null : $name]);
        }
    }
}
