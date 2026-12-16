<?php

namespace Tests\Feature;

use App\Models\{Course, Document, Subject, University, User};
use App\Services\StorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DocumentUploadTargetTest extends TestCase
{
    public function test_admin_can_approve_a_new_course_document_for_a_school_without_a_manager(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null]);
        (require database_path('migrations/2026_01_01_000001_create_docshare_tables.php'))->up();
        Queue::fake();
        $this->mock(StorageService::class)->shouldReceive('put')->once();
        $school = University::create(['name' => 'School A']);
        $other = University::create(['name' => 'School B']);
        $subject = Subject::create(['name' => 'Mathematics']);
        $users = [];
        foreach (['user', 'manager', 'admin'] as $role) {
            $users[$role] = User::create(['name' => $role, 'email' => "$role@example.test", 'role' => $role,
                'status' => 'active', 'email_verified_at' => now(), 'university_id' => $role === 'manager' ? $other->id : null]);
        }

        $this->actingAs($users['user'])->post(route('documents.store'), [
            'university_name' => $school->name, 'course_name' => 'Algebra', 'title' => 'Lecture notes',
            'file' => UploadedFile::fake()->createWithContent('notes.pdf', "%PDF-1.4\nLecture notes"),
        ])->assertSessionHasNoErrors()->assertRedirect(route('documents.mine'));
        $document = Document::where('university_id', $school->id)->sole();
        $this->assertSame('pending', $document->status);
        $this->assertNull($document->course_id);
        $approval = ['course_name' => 'Algebra', 'subject_id' => $subject->id];
        $this->actingAs($users['manager'])->post(route('manager.documents.approve', $document), $approval)->assertNotFound();
        $this->actingAs($users['admin'])->post(route('admin.documents.approve', $document), $approval)
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.documents.pending'));
        $course = Course::where('university_id', $school->id)->where('name', 'Algebra')->sole();
        $this->assertDatabaseHas('documents', ['id' => $document->id, 'course_id' => $course->id,
            'status' => 'approved', 'reviewed_by' => $users['admin']->id]);
    }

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
