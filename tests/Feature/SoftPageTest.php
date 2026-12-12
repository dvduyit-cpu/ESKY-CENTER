<?php

namespace Tests\Feature;

use App\Models\{LanguageCollaborator,LanguageProgram,LanguageLevel,LanguageCourse,LanguageLead,Role,User};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SoftPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_creating_a_lead_redirects_to_a_detail_page_that_supports_soft_updates(): void
    {
        $role=Role::firstOrCreate(['code'=>'admin'],['name'=>'Admin']);
        $user=User::create(['role_id'=>$role->id,'name'=>'Soft lead admin','email'=>'soft-lead@example.test','password'=>'test-password','active'=>true,'must_change_password'=>false]);
        $this->actingAs($user);
        $program=LanguageProgram::create(['code'=>'SOFT-PROGRAM','name'=>'Soft test program','active'=>true]);
        $level=LanguageLevel::create(['language_program_id'=>$program->id,'code'=>'SOFT-LEVEL','name'=>'Soft test level','expected_sessions'=>12,'default_tuition'=>0]);
        $course=LanguageCourse::create(['code'=>'SOFT-COURSE','name'=>'Soft test course','language_program_id'=>$program->id,'language_level_id'=>$level->id,'tuition'=>0,'sessions'=>12,'active'=>true]);
        $collaborator=LanguageCollaborator::create(['code'=>'SOFT-LEAD-CTV','name'=>'Soft lead collaborator','commission_rate'=>0,'active'=>true]);
        $payload=[
            'name'=>'Soft test new lead','phone'=>'0909999917','received_at'=>'2026-12-12',
            'language_course_id'=>$course->id,'language_collaborator_id'=>$collaborator->id,'status'=>'new',
        ];
        $create=route('language-leads.create');
        $this->get($create)->assertOk();
        $this->from($create)->post(route('language-leads.store'),array_replace($payload,['name'=>'']))
            ->assertRedirect($create)->assertSessionHasErrors('name')->assertSessionHasInput('phone',$payload['phone']);
        $this->assertSame(0,LanguageLead::where('phone',$payload['phone'])->count());
        $this->get($create)->assertOk()->assertSee('Vui lòng nhập họ tên khách hàng.');
        $saved=$this->from($create)->post(route('language-leads.store'),$payload)->assertSessionHasNoErrors();
        $lead=LanguageLead::where('name','Soft test new lead')->sole();
        $detail=route('language-leads.show',$lead);
        $saved->assertRedirect($detail);
        $this->assertSame(1,LanguageLead::where('phone',$payload['phone'])->count());
        $this->get(route('language-leads.show',$lead))->assertOk()->assertSee('data-soft-page',false)
            ->assertSee('template data-soft-page-scripts',false)->assertSee('Đã thêm học viên tiềm năng.')
            ->assertSee($payload['name'])->assertSee($payload['phone'])->assertViewHas('item',fn($item)=>$item->id===$lead->id);
        $this->from($create)->post(route('language-leads.store'),$payload)->assertSessionHasNoErrors()
            ->assertRedirect($detail)->assertSessionHas('warning');
        $this->assertSame(1,LanguageLead::where('phone',$payload['phone'])->count());
        $this->get($detail)->assertOk()->assertSee('data-soft-page',false)->assertSee('Hệ thống không tạo trùng');
        $this->get($detail)->assertOk()->assertSee($payload['name'])->assertSee($payload['phone']);
    }

    public function test_supported_list_and_create_pages_render_with_the_async_script_slot(): void
    {
        $role=Role::firstOrCreate(['code'=>'admin'],['name'=>'Admin']);
        $user=User::create(['role_id'=>$role->id,'name'=>'Soft page render admin','email'=>'soft-page-render@example.test','password'=>'test-password','active'=>true,'must_change_password'=>false]);
        $this->actingAs($user);
        foreach (['language-students','language-leads','language-collaborators','language-discounts','language-programs','language-classes','language-center-courses'] as $module) {
            foreach (['index','create'] as $action) {
                $this->get(route($module.'.'.$action))->assertOk()->assertSee('data-soft-page',false)
                    ->assertSee('template data-soft-page-scripts',false)->assertSee('soft-pages.js');
            }
        }
    }

    public function test_collaborator_html_flow_supports_partial_updates_and_server_validation(): void
    {
        $this->assertSame('esky_automated_test',\Illuminate\Support\Facades\DB::getDatabaseName());
        $role=Role::firstOrCreate(['code'=>'admin'],['name'=>'Admin']);
        $user=User::create(['role_id'=>$role->id,'name'=>'Soft page admin','email'=>'soft-page@example.test','password'=>'test-password','active'=>true,'must_change_password'=>false]);
        $this->actingAs($user);
        $this->get(route('language-collaborators.create'))->assertOk()->assertSee('data-soft-page',false)
            ->assertSee('template data-soft-page-scripts',false)->assertSee('soft-pages.js');
        $payload=['name'=>'Soft page collaborator','commission_rate'=>5,'active'=>1];
        $this->from(route('language-collaborators.create'))->post(route('language-collaborators.store'),$payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('language-collaborators.index'));
        $item=LanguageCollaborator::where('name',$payload['name'])->sole();
        $this->get(route('language-collaborators.index'))->assertOk()->assertSee($payload['name'])
            ->assertSee('Đã thêm cộng tác viên.')->assertSee('data-soft-page',false);

        $edit=route('language-collaborators.edit',$item);
        $this->from($edit)->put(route('language-collaborators.update',$item),array_replace($payload,['commission_rate'=>150]))
            ->assertSessionHasErrors('commission_rate')->assertRedirect($edit);
        $this->get($edit)->assertOk()->assertSee('alert-danger',false);
        $this->assertSame(5.0,(float)$item->fresh()->commission_rate);
        $this->put(route('language-collaborators.update',$item),array_replace($payload,['commission_rate'=>7]))
            ->assertSessionHasNoErrors()->assertRedirect(route('language-collaborators.index'));
        $this->assertSame(7.0,(float)$item->fresh()->commission_rate);
        $this->get(route('language-collaborators.index',['q'=>$payload['name'],'page'=>1]))->assertOk()->assertSee($payload['name']);
        $this->from(route('language-collaborators.index'))->delete(route('language-collaborators.destroy',$item))
            ->assertSessionHasNoErrors()->assertRedirect(route('language-collaborators.index'));
        $this->get(route('language-collaborators.index'))->assertOk()->assertDontSee($payload['name']);
    }
}
