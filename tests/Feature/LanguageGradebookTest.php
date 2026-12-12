<?php
namespace Tests\Feature;
use App\Models\{LanguageClass,LanguageCourse,LanguageEnrollment,LanguageLevel,LanguageProgram,LanguageStudent,LanguageStudentScore,LanguageClassLesson,LanguageClassAttendance,User};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LanguageGradebookTest extends TestCase
{
    use DatabaseTransactions;
    private LanguageClass $class;
    private LanguageEnrollment $enrollment;
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('esky_automated_test', \Illuminate\Support\Facades\DB::getDatabaseName());
        $this->travelTo(now()->setDate(2026,12,12));
        $this->actingAs($this->createAdminUser('gradebook@example.test'));
        [$student, , $this->class]=$this->createScenario('GRADE');
        $this->enrollment=LanguageEnrollment::create(['language_class_id'=>$this->class->id,'language_student_id'=>$student->id,'enrolled_at'=>'2026-08-01','tuition'=>0,'discount'=>0,'status'=>'studying']);
    }
    private function payload(array $overrides=[]): array
    {
        return array_replace(['test_date'=>'2025-11-15','test_name'=>'Historical test','test_type'=>'regular','score'=>7,'max_score'=>10,'note'=>'Initial note','gradebook_modal'=>'score','modal_enrollment_id'=>$this->enrollment->id],$overrides);
    }
    private function addScore(): LanguageStudentScore
    {
        $this->post(route('teacher-classes.scores.store',[$this->class,$this->enrollment]),$this->payload())
            ->assertSessionHasNoErrors()->assertRedirect(route('teacher-classes.gradebook',[$this->class,'month'=>'2025-11']));
        return $this->enrollment->scores()->firstOrFail();
    }
    public function test_past_year_score_is_saved_and_visible_in_its_month(): void
    {
        $score=$this->addScore();
        $this->assertSame('2025-11-15',$score->test_date->toDateString());
        $this->get(route('teacher-classes.gradebook',[$this->class,'month'=>'2025-11']))->assertOk()->assertSee('Historical test')->assertSee('Chỉnh sửa')->assertSee('data-edit-score',false);
    }
    public function test_edit_changes_the_existing_record_and_can_move_it_to_another_month(): void
    {
        $score=$this->addScore();
        $this->put(route('teacher-classes.scores.update',[$this->class,$this->enrollment,$score]),$this->payload(['test_date'=>'2026-10-05','test_name'=>'Corrected test','test_type'=>'oral','score'=>9,'max_score'=>20,'note'=>'Corrected note']))
            ->assertSessionHasNoErrors()->assertRedirect(route('teacher-classes.gradebook',[$this->class,'month'=>'2026-10']));
        $this->assertSame(1,$this->enrollment->scores()->count());
        $this->assertDatabaseHas('language_student_scores',['id'=>$score->id,'test_date'=>'2026-10-05','score'=>9,'max_score'=>20,'note'=>'Corrected note','test_type'=>'oral']);
        $this->get(route('teacher-classes.gradebook',[$this->class,'month'=>'2026-10']))->assertOk()->assertSee('Corrected test');
    }
    public function test_invalid_edit_keeps_original_score_and_returns_input(): void
    {
        $score=$this->addScore();
        $this->from(route('teacher-classes.gradebook',$this->class))->put(route('teacher-classes.scores.update',[$this->class,$this->enrollment,$score]),$this->payload(['score'=>11,'score_id'=>$score->id]))
            ->assertSessionHasErrors('score')->assertSessionHasInput('score_id',$score->id);
        $this->assertSame('7.00',$score->fresh()->score);
    }
    public function test_entering_scores_for_two_students_keeps_both_scores_visible_across_months(): void
    {
        $first=$this->addScore();
        $student=$this->enrollment->student->replicate();
        $student->code='SECOND-GRADE';
        $student->save();
        $second=$this->enrollment->replicate();
        $second->language_student_id=$student->id;
        $second->save();

        $this->get(route('teacher-classes.gradebook',[$this->class,'month'=>'2025-11']))->assertOk();
        $this->post(route('teacher-classes.scores.store',[$this->class,$second]),$this->payload([
            'modal_enrollment_id'=>$second->id,'test_date'=>'2026-12-12','test_name'=>'Second student test','score'=>8,
        ]))->assertSessionHasNoErrors()->assertRedirect(route('teacher-classes.gradebook',[$this->class,'month'=>'2026-12']));

        $this->assertDatabaseHas('language_student_scores',['id'=>$first->id,'language_enrollment_id'=>$this->enrollment->id,'score'=>7]);
        $this->assertSame(1,$this->enrollment->scores()->count());
        $this->assertSame(1,$second->scores()->count());
        $this->get(route('teacher-classes.gradebook',[$this->class,'month'=>'2026-12']))->assertOk()
            ->assertSee('Historical test')->assertSee('Second student test')->assertSee('7.0/10')->assertSee('8.0/10');

        $this->post(route('teacher-classes.scores.store',[$this->class,$second]),$this->payload([
            'modal_enrollment_id'=>$second->id,'test_date'=>'2025-11-16','test_name'=>'Same month second student','score'=>6,
        ]))->assertSessionHasNoErrors();
        $this->get(route('teacher-classes.gradebook',[$this->class,'month'=>'2025-11']))->assertOk()
            ->assertSee('Historical test')->assertSee('Same month second student')->assertSee('Second student test');
        $this->assertSame('7.00',$first->fresh()->score);
    }
    public function test_deleting_score_reopens_the_same_student_modal_in_the_current_month(): void
    {
        $first=$this->addScore();
        $remaining=$this->enrollment->scores()->create([
            'test_date'=>'2025-11-16','test_name'=>'Remaining score','test_type'=>'regular','score'=>8,'max_score'=>10,
        ]);
        $page=route('teacher-classes.gradebook',[$this->class,'month'=>'2026-12']);
        $this->delete(route('teacher-classes.scores.destroy',[$this->class,$this->enrollment,$first]),['return_month'=>'2026-12'])
            ->assertSessionHasNoErrors()->assertRedirect($page)
            ->assertSessionHas('score_enrollment_id',$this->enrollment->id);
        $this->assertDatabaseMissing('language_student_scores',['id'=>$first->id]);
        $response=$this->get($page)->assertOk()->assertSee('Remaining score')->assertDontSee('Historical test');
        $this->assertStringContainsString('const requestedModal="scoreModal'.$this->enrollment->id.'";',$response->getContent());

        $this->delete(route('teacher-classes.scores.destroy',[$this->class,$this->enrollment,$remaining]),['return_month'=>'2026-12'])
            ->assertRedirect($page)->assertSessionHas('score_enrollment_id',$this->enrollment->id);
        $response=$this->get($page)->assertOk()->assertSee('Chưa có điểm kiểm tra.');
        $this->assertStringContainsString('const requestedModal="scoreModal'.$this->enrollment->id.'";',$response->getContent());
    }
    public function test_ajax_score_actions_return_json_and_preserve_other_students_scores(): void
    {
        $first=$this->addScore();
        $student=$this->enrollment->student->replicate();
        $student->code='AJAX-SECOND'; $student->save();
        $second=$this->enrollment->replicate();
        $second->language_student_id=$student->id; $second->save();
        $this->postJson(route('teacher-classes.scores.store',[$this->class,$second]),$this->payload(['score'=>8]))
            ->assertOk()->assertJsonStructure(['message']);
        $score=$second->scores()->sole();
        $url=route('teacher-classes.scores.update',[$this->class,$second,$score]);
        $this->putJson($url,$this->payload(['score'=>11]))->assertUnprocessable()->assertJsonValidationErrors('score');
        $this->assertSame('8.00',$score->fresh()->score);
        $this->putJson($url,$this->payload(['score'=>9]))->assertOk()->assertJsonStructure(['message']);
        $this->assertSame('9.00',$score->fresh()->score);
        $this->deleteJson(route('teacher-classes.scores.destroy',[$this->class,$second,$score]),['return_month'=>'2026-12'])
            ->assertOk()->assertJsonStructure(['message'])->assertSessionMissing('score_enrollment_id');
        $this->assertDatabaseMissing('language_student_scores',['id'=>$score->id]);
        $this->assertSame('7.00',$first->fresh()->score);
        $this->postJson(route('teacher-classes.scores.store',[$this->class,$second]),$this->payload(['test_date'=>'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors('test_date');
    }
    public function test_score_from_another_enrollment_cannot_be_edited(): void
    {
        $score=$this->addScore();
        $student=$this->enrollment->student->replicate(); $student->code='OTHER-GRADE'; $student->save();
        $other=$this->enrollment->replicate(); $other->language_student_id=$student->id; $other->save();
        $this->put(route('teacher-classes.scores.update',[$this->class,$other,$score]),$this->payload())->assertNotFound();
    }
    public function test_two_named_students_keep_their_own_scores_after_sequential_entry_and_edit(): void
    {
        $this->enrollment->student->update(['name'=>'Học viên thử A']);
        $student=$this->enrollment->student->replicate();
        $student->fill(['code'=>'TEST-STUDENT-B','name'=>'Học viên thử B','email'=>'gradebook-b@example.test'])->save();
        $second=$this->enrollment->replicate();
        $second->language_student_id=$student->id;
        $second->save();

        $page=route('teacher-classes.gradebook',[$this->class,'month'=>'2026-12']);
        $row=function ($response, string $name): string {
            $document=new \DOMDocument();
            @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(),LIBXML_NONET);
            $nodes=(new \DOMXPath($document))->query('//section//table[contains(concat(" ",normalize-space(@class)," ")," align-middle ")]/tbody/tr[td/strong[text()="'.$name.'"]]');
            $this->assertSame(1,$nodes->length,'Expected exactly one summary row for '.$name);
            return preg_replace('/\s+/u',' ',$nodes->item(0)->textContent);
        };
        $this->get($page)->assertOk()->assertSee('Học viên thử A')->assertSee('Học viên thử B');

        foreach ([[$this->enrollment,7,'Test A'],[$second,8,'Test B']] as [$enrollment,$value,$name]) {
            $this->post(route('teacher-classes.scores.store',[$this->class,$enrollment]),$this->payload([
                'test_date'=>'2026-12-10','test_name'=>$name,'score'=>$value,'modal_enrollment_id'=>$enrollment->id,
            ]))->assertSessionHasNoErrors()->assertRedirect($page);
            $response=$this->get($page)->assertOk();
            $this->assertStringContainsString('7.0/10',$row($response,'Học viên thử A'));
        }
        $this->assertStringContainsString('8.0/10',$row($response,'Học viên thử B'));
        $first=$this->enrollment->scores()->sole();
        $secondScore=$second->scores()->sole();
        $this->assertSame('7.00',$first->score);
        $this->assertSame('8.00',$secondScore->score);

        $this->put(route('teacher-classes.scores.update',[$this->class,$second,$secondScore]),$this->payload([
            'test_date'=>'2026-12-10','test_name'=>'Test B edited','score'=>9,'modal_enrollment_id'=>$second->id,
        ]))->assertSessionHasNoErrors()->assertRedirect($page);
        $response=$this->get($page)->assertOk();
        $this->assertStringContainsString('7.0/10',$row($response,'Học viên thử A'));
        $this->assertStringContainsString('9.0/10',$row($response,'Học viên thử B'));
        $this->assertSame('7.00',$first->fresh()->score);
        $this->assertSame('9.00',$secondScore->fresh()->score);
        $this->assertSame(1,$this->enrollment->scores()->count());
        $this->assertSame(1,$second->scores()->count());
    }
    public function test_attendance_totals_count_present_and_late_across_months_only(): void
    {
        foreach(['present','late','absent','excused','present'] as $i=>$status){
            $lesson=LanguageClassLesson::create(['language_class_id'=>$this->class->id,'lesson_date'=>'2026-'.($i===0?'10':'11').'-'.(10+$i),'start_time'=>'18:00','end_time'=>'19:30','attendance_marked_at'=>$i===4?null:now()]);
            LanguageClassAttendance::create(['language_class_lesson_id'=>$lesson->id,'language_enrollment_id'=>$this->enrollment->id,'status'=>$status]);
        }
        $this->get(route('teacher-classes.gradebook',[$this->class,'month'=>'2026-12']))->assertOk()
            ->assertViewHas('attendanceCounts',fn($counts)=>$counts->get($this->enrollment->id)===2)
            ->assertSee('2/12 buổi')->assertSee('Số buổi tham gia toàn khóa');
    }
    private function createAdminUser(string $email): User
    {
        $user = User::create([
            'role_id' => \App\Models\Role::firstOrCreate(['code'=>'admin'],['name'=>'Admin'])->id,
            'name' => 'Admin User',
            'email' => $email,
            'password' => 'secret123',
            'active' => true,
            'must_change_password' => false,
        ]);

        $user->setRelation('role', new \App\Models\Role([
            'code' => 'admin',
            'name' => 'Admin',
        ]));

        return $user;
    }

    private function createScenario(string $suffix): array
    {
        $program = LanguageProgram::create([
            'code' => 'PRG-'.$suffix,
            'name' => 'Program '.$suffix,
            'active' => true,
        ]);

        $level = LanguageLevel::create([
            'language_program_id' => $program->id,
            'code' => 'LVL-'.$suffix,
            'name' => 'Level '.$suffix,
            'expected_sessions' => 12,
            'default_tuition' => 1200000,
        ]);

        $course = LanguageCourse::create([
            'code' => 'CRS-'.$suffix,
            'name' => 'Course '.$suffix,
            'language_program_id' => $program->id,
            'language_level_id' => $level->id,
            'tuition' => 1200000,
            'sessions' => 12,
            'active' => true,
        ]);

        $student = LanguageStudent::create([
            'code' => 'HV-'.$suffix,
            'name' => 'Hoc vien '.$suffix,
            'registered_at' => '2026-08-01',
            'status' => 'studying',
            'phone' => '0912345678',
            'email' => 'student-'.$suffix.'@example.test',
            'language_course_id' => $course->id,
        ]);

        $class = LanguageClass::create([
            'code' => 'CLS-'.$suffix,
            'name' => 'Class '.$suffix,
            'language_program_id' => $program->id,
            'language_level_id' => $level->id,
            'language_course_id' => $course->id,
            'start_date' => '2026-08-01',
            'expected_end_date' => '2026-09-30',
            'default_start_time' => '18:00:00',
            'default_end_time' => '19:30:00',
            'expected_sessions' => 12,
            'max_students' => 20,
            'default_tuition' => 1200000,
            'status' => 'active',
        ]);

        return [$student, $course, $class];
    }
}
