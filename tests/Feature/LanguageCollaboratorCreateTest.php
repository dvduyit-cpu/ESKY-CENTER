<?php

namespace Tests\Feature;

use App\Models\{LanguageCollaborator,Role,User};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

class LanguageCollaboratorCreateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_create_url_matches_create_action_instead_of_collaborator_detail(): void
    {
        $route=app('router')->getRoutes()->match(Request::create('/language-collaborators/create'));
        $this->assertSame('language-collaborators.create',$route->getName());
    }

    public function test_admin_can_open_create_and_existing_detail_and_edit_pages(): void
    {
        $this->assertSame('esky_automated_test',\Illuminate\Support\Facades\DB::getDatabaseName());
        $role=Role::firstOrCreate(['code'=>'admin'],['name'=>'Admin']);
        $admin=User::create(['role_id'=>$role->id,'name'=>'Collaborator test admin','email'=>'collaborator-create@example.test','password'=>'test-password','active'=>true,'must_change_password'=>false]);
        $this->actingAs($admin);
        $this->get(route('language-collaborators.create'))->assertOk()
            ->assertViewIs('language.collaborators.form')->assertSee('Thêm cộng tác viên')
            ->assertViewHas('item',fn($item)=>!$item->exists);
        $collaborator=LanguageCollaborator::create(['code'=>'CTV-CREATE-TEST','name'=>'Collaborator route test','commission_rate'=>0,'active'=>true]);
        $this->get(route('language-collaborators.show',$collaborator))->assertOk()->assertViewIs('language.collaborators.show');
        $this->get(route('language-collaborators.edit',$collaborator))->assertOk()->assertViewIs('language.collaborators.form');
        $this->get('/language-collaborators/999999999')->assertNotFound();
    }
}
