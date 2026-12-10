<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_users_can_log_in_and_see_the_home_page(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Welcome');
    }

    public function test_regular_users_cannot_upload_files(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)
            ->post('/projects/TSE-000-000/protocol/files', [
                'files' => [UploadedFile::fake()->create('protocol.pdf', 10, 'application/pdf')],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_administrators_can_upload_files_but_not_delete_them(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post('/projects/TSE-100-000/ppmp/files', [
                'files' => [UploadedFile::fake()->create('ppmp.pdf', 10, 'application/pdf')],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('documents', 1);

        $document = \App\Models\Document::first();
        $this->actingAs($admin)->delete('/documents/'.$document->id)->assertForbidden();
    }

    public function test_only_super_administrators_manage_accounts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($admin)->get('/accounts')->assertForbidden();
        $this->actingAs($superAdmin)->get('/accounts')->assertOk();

        $this->actingAs($superAdmin)->post('/accounts', [
            'name' => 'New Person',
            'email' => 'new.person@sed.local',
            'role' => User::ROLE_USER,
            'password' => 'Str0ngPassw0rd!',
            'password_confirmation' => 'Str0ngPassw0rd!',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'new.person@sed.local', 'role' => User::ROLE_USER]);
    }

    public function test_projects_page_opens_with_dropdown_and_document_tabs(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)->get('/projects')->assertRedirect('/projects/TSE-000-000/protocol');

        $this->actingAs($user)->get('/projects/TSE-200-000/legal')
            ->assertOk()
            ->assertSee('TSE-300-000 | Policy Research and Advocacy', false)
            ->assertSee('Legal')
            ->assertSee('PPMP');
    }

    public function test_login_page_has_a_password_peek_button(): void
    {
        $this->get('/login')->assertOk()->assertSee('data-password-toggle', false);
    }

    public function test_contract_period_must_fall_inside_the_entered_year(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $file = fn () => UploadedFile::fake()->create('contract.pdf', 10, 'application/pdf');

        $this->actingAs($admin)->post('/contracts/contract', [
            'contractor_name' => 'Acme Services',
            'year' => 2026,
            'period_from' => '2025-12-01',
            'period_to' => '2026-03-31',
            'files' => [$file()],
        ])->assertSessionHasErrors('period_from');

        $this->actingAs($admin)->post('/contracts/rfp', [
            'contractor_name' => 'Acme Services',
            'year' => 2026,
            'period_from' => '2026-02-01',
            'period_to' => '2026-06-30',
            'files' => [$file()],
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-02-01', \App\Models\Document::where('category', 'rfp')->firstOrFail()->period_from->toDateString());
    }

    public function test_deleted_accounts_go_to_the_inactive_list_and_can_be_restored(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($superAdmin)->delete('/accounts/'.$member->id)->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $member->id]);

        $this->actingAs($admin)->get('/accounts/inactive')->assertOk()->assertSee($member->email);
        $this->actingAs($admin)->post('/accounts/'.$member->id.'/restore')->assertRedirect();
        $this->assertNotSoftDeleted('users', ['id' => $member->id]);

        $this->actingAs($member)->get('/accounts/inactive')->assertForbidden();
    }
}
