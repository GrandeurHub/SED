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
        $this->grantProjects($admin);

        $this->actingAs($admin)
            ->post('/projects/TSE-100-000/ppmp/files', [
                'title' => 'PPMP 2026', 'year' => 2026,
                'files' => [UploadedFile::fake()->create('ppmp.pdf', 10, 'application/pdf')],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('documents', 1);

        $document = \App\Models\Document::first();
        $this->actingAs($admin)->delete('/documents/'.$document->id)->assertForbidden();
    }

    public function test_super_administrators_and_administrators_manage_accounts_but_users_do_not(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($member)->get('/accounts')->assertForbidden();
        $this->actingAs($admin)->get('/accounts')->assertOk();
        $this->actingAs($superAdmin)->get('/accounts')->assertOk();

        foreach ([$admin, $superAdmin] as $actor) {
            $email = 'new.'.$actor->role.'@sed.local';
            $this->actingAs($actor)->post('/accounts', [
                'first_name' => 'New',
                'last_name' => 'Person',
                'email' => $email,
                'role' => User::ROLE_USER,
                'password' => 'Str0ngPassw0rd!',
                'password_confirmation' => 'Str0ngPassw0rd!',
            ])->assertRedirect();

            $this->assertDatabaseHas('users', ['email' => $email, 'role' => User::ROLE_USER, 'name' => 'New Person']);
        }

        // The Account Management link goes to the account list for both.
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('href="'.route('accounts.index').'"', false);
        $this->actingAs($superAdmin)->get('/')->assertOk()->assertSee('href="'.route('accounts.index').'"', false);
    }

    public function test_administrators_cannot_touch_super_administrator_accounts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'first_name' => 'Sue', 'last_name' => 'Boss']);
        $other = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);
        $form = fn (array $extra = []) => array_merge([
            'first_name' => 'Changed', 'last_name' => 'Name', 'email' => 'changed'.uniqid().'@sed.local', 'role' => User::ROLE_USER,
        ], $extra);

        // An Administrator can edit and delete Administrators and Users...
        $this->actingAs($admin)->put('/accounts/'.$member->id, $form(['role' => User::ROLE_ADMIN]))->assertSessionHasNoErrors();
        $this->assertSame(User::ROLE_ADMIN, $member->fresh()->role);
        $this->actingAs($admin)->put('/accounts/'.$other->id, $form())->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete('/accounts/'.$other->id)->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $other->id]);

        // ...but cannot hand out the Super Administrator role, create or promote one...
        $this->actingAs($admin)->post('/accounts', $form(['role' => User::ROLE_SUPER_ADMIN, 'password' => 'Str0ngPassw0rd!', 'password_confirmation' => 'Str0ngPassw0rd!']))
            ->assertSessionHasErrors('role');
        $this->actingAs($admin)->put('/accounts/'.$member->id, $form(['role' => User::ROLE_SUPER_ADMIN]))->assertSessionHasErrors('role');
        $this->actingAs($admin)->put('/accounts/'.$admin->id, $form(['role' => User::ROLE_SUPER_ADMIN]))->assertSessionHasErrors('role');
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);

        // ...and cannot edit, delete or restore a Super Administrator.
        $this->actingAs($admin)->put('/accounts/'.$super->id, $form())->assertForbidden();
        $this->actingAs($admin)->delete('/accounts/'.$super->id)->assertForbidden();
        $this->assertNotSoftDeleted('users', ['id' => $super->id]);
        $super2 = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $super2->delete();
        $this->actingAs($admin)->post('/accounts/'.$super2->id.'/restore')->assertForbidden();
        $this->assertSoftDeleted('users', ['id' => $super2->id]);

        // The list shows the Super Administrator as view only, and the role box has no Super Administrator choice.
        $page = $this->actingAs($admin)->get('/accounts')->assertOk()->assertSee('Sue Boss')->assertSee('View only');
        $this->assertStringNotContainsString('<option value="super_admin"', $page->getContent());

        // A Super Administrator still manages everything.
        $this->actingAs($super)->put('/accounts/'.$member->id, $form(['role' => User::ROLE_SUPER_ADMIN]))->assertSessionHasNoErrors();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $member->fresh()->role);
        $this->assertStringContainsString('<option value="super_admin"', $this->actingAs($super)->get('/accounts')->getContent());
    }

    public function test_clicking_a_name_in_the_account_list_opens_that_profile_in_a_pop_up(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create([
            'role' => User::ROLE_USER, 'first_name' => 'Zharen', 'middle_name' => 'May', 'last_name' => 'Borja',
            'id_number' => '21-0126', 'email' => 'zharen@sed.local', 'employment_type' => User::EMPLOYMENT_CONTRACT,
        ]);
        $this->contractFor($member, ['category' => 'contract', 'position' => 'Research Assistant', 'year' => 2026, 'period_from' => '2026-02-01', 'period_to' => '2026-12-31']);
        $this->contractFor($member, ['category' => 'contract', 'position' => 'Project Assistant', 'year' => 2025, 'period_from' => '2025-01-01', 'period_to' => '2025-06-30']);

        // Every name in the list is a button that points at that account's profile; the pop-up is on the page.
        $this->actingAs($admin)->get('/accounts')->assertOk()
            ->assertSee('data-account-profile="'.route('accounts.profile', $member).'"', false)
            ->assertSee('id="account-profile-modal"', false)
            ->assertSee('data-account-profile-body', false);

        // The pop-up shows the profile: ID number, current position and every contract with its duration.
        $this->actingAs($admin)->get('/accounts/'.$member->id.'/profile')->assertOk()
            ->assertSeeInOrder(['Zharen May Borja', 'zharen@sed.local', 'User', 'Contract of Service', 'ID Number', '21-0126', 'Current Position', 'Research Assistant',
                'Contracts', 'Position', 'Duration', 'Research Assistant', 'Feb 01 – Dec 31, 2026', 'Project Assistant', 'Jan 01 – Jun 30, 2025'], false)
            ->assertDontSee('<html', false);

        // Inactive accounts open too, and the Inactive list has the same pop-up.
        $member->delete();
        $this->actingAs($admin)->get('/accounts/'.$member->id.'/profile')->assertOk()->assertSee('Inactive')->assertSee('Zharen May Borja');
        $this->actingAs($admin)->get('/accounts/inactive')->assertOk()
            ->assertSee('data-account-profile="'.route('accounts.profile', $member).'"', false)
            ->assertSee('id="account-profile-modal"', false);

        // Plain Users cannot open other people's profiles.
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $this->actingAs($user)->get('/accounts/'.$admin->id.'/profile')->assertForbidden();
    }

    public function test_projects_page_opens_with_dropdown_and_document_tabs(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $this->grantProjects($user);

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

        $contractor = User::factory()->create([
            'first_name' => 'Juan', 'middle_name' => 'Pedro', 'last_name' => 'Dela Cruz', 'id_number' => 'SC-0001',
        ]);

        $this->actingAs($admin)->post('/contracts/contract', [
            'contractor_user_id' => $contractor->id,
            'year' => 2026,
            'period_from' => '2025-12-01',
            'period_to' => '2026-03-31',
            'files' => [$file()],
        ])->assertSessionHasErrors('period_from');

        $this->actingAs($admin)->post('/contracts/rfp', [
            'request_type' => 'renewal',
            'contractor_user_id' => $contractor->id,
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

    public function test_everyone_manages_their_own_profile_photo_from_the_camera_icon(): void
    {
        Storage::fake('local');
        $file = fn () => UploadedFile::fake()->create('me.png', 50, 'image/png');

        foreach ([User::ROLE_USER, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN] as $role) {
            $user = User::factory()->create(['role' => $role]);

            // The camera icon sits on the photo; the old upload form at the bottom of the page is gone.
            $this->actingAs($user)->get('/profile')->assertOk()
                ->assertSee('avatar-edit__camera', false)
                ->assertSee('data-avatar-input', false)
                ->assertDontSee('Upload a new photo')
                ->assertDontSee('Save photo');

            $this->actingAs($user)->post('/profile', ['avatar' => $file()])->assertSessionHasNoErrors();
            $this->assertNotNull($user->fresh()->avatar_path);
            $this->actingAs($user)->get('/avatars/'.$user->id)->assertOk();

            // With a photo, the same hover also offers to remove it.
            $this->actingAs($user)->get('/profile')->assertSee('avatar-edit__remove', false);
            $this->actingAs($user)->post('/profile', ['remove_avatar' => 1])->assertSessionHasNoErrors();
            $this->assertNull($user->fresh()->avatar_path);
        }
    }

    public function test_profile_lists_every_uploaded_contract_with_its_position_and_duration(): void
    {
        Storage::fake('local');
        $mine = User::factory()->create(['role' => User::ROLE_USER, 'first_name' => 'Zharen', 'last_name' => 'Borja', 'id_number' => '21-0126']);
        $other = User::factory()->create(['role' => User::ROLE_USER, 'id_number' => '99-0001']);

        $this->contractFor($mine, ['category' => 'contract', 'position' => 'Research Assistant', 'year' => 2025, 'period_from' => '2025-01-01', 'period_to' => '2025-06-30']);
        $this->contractFor($mine, ['category' => 'contract', 'position' => 'Senior Research Assistant', 'year' => 2026, 'period_from' => '2026-02-01', 'period_to' => '2026-12-31']);
        $this->contractFor($mine, ['category' => 'rfp', 'position' => 'Only An RFP Position', 'year' => 2026, 'period_from' => '2026-03-01', 'period_to' => '2026-04-30']);
        $this->contractFor($other, ['category' => 'contract', 'position' => 'Someone Elses Position', 'year' => 2026, 'period_from' => '2026-01-01', 'period_to' => '2026-12-31']);

        $this->actingAs($mine)->get('/profile')->assertOk()
            ->assertSeeInOrder(['ID Number', '21-0126', 'Current Position', 'Contracts', 'Position', 'Duration',
                'Senior Research Assistant', 'Feb 01 – Dec 31, 2026', 'Research Assistant', 'Jan 01 – Jun 30, 2025'], false)
            ->assertDontSee('Only An RFP Position')
            ->assertDontSee('Someone Elses Position');

        // Nothing to list for an account with no contract.
        $none = User::factory()->create(['role' => User::ROLE_USER]);
        $this->actingAs($none)->get('/profile')->assertOk()->assertDontSee('Duration');
    }

    public function test_project_titles_are_shown_in_full_in_settings(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $long = 'Socioeconomic Researches on the Philippine Rice Industry and Its Value Chain Across Regions';
        \App\Models\Project::create(['code' => 'TSE-900-000', 'title' => $long]);

        // The title sits in a box that grows with the text, so none of it is cut off.
        $this->actingAs($admin)->get('/settings/projects')->assertOk()
            ->assertSee('<textarea name="title"', false)
            ->assertSee('data-autogrow', false)
            ->assertSee($long);
    }

    public function test_inventory_can_be_exported_to_excel_and_pdf(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        \App\Models\InventoryItem::create([
            'barcode_number' => 'SED-0001',
            'item_name' => 'Laptop',
            'category' => 'IT Equipment',
            'quantity' => 2,
            'unit' => 'pcs',
            'unit_cost' => 45000,
            'accountable' => 'Aileen C. Litonjua',
            'co_accountable' => 'Rowena G. Manalili',
            'item_condition' => 'Serviceable',
            'date_acquired' => '2026-03-15',
        ]);

        $excel = $this->actingAs($admin)->get('/inventory/export/xlsx');
        $excel->assertOk();
        $this->assertStringStartsWith('PK', $excel->getContent());

        $pdf = $this->actingAs($admin)->get('/inventory/export/pdf?condition=Serviceable');
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $this->actingAs($admin)->get('/inventory/export/csv')->assertNotFound();
    }

    public function test_inventory_items_use_barcode_and_accountable_fields(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->staff('Alice', 'B.', 'Mataia', User::EMPLOYMENT_PERMANENT);
        $this->staff('Maria', null, 'Santos', User::EMPLOYMENT_CONTRACT);

        $this->actingAs($admin)->post('/inventory', [
            'barcode_number' => 'SED-0002',
            'item_name' => 'Printer',
            'category' => 'Office Equipment',
            'quantity' => 1,
            'accountable' => 'Alice B. Mataia',
            'co_accountable' => 'Maria Santos',
            'item_condition' => 'Under Repair',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('inventory_items', ['barcode_number' => 'SED-0002', 'co_accountable' => 'Maria Santos']);
    }

    public function test_accountable_must_come_from_the_list(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->post('/inventory', [
            'item_name' => 'Scanner',
            'category' => 'Office Equipment',
            'quantity' => 1,
            'accountable' => 'Someone Else',
            'item_condition' => 'Serviceable',
        ])->assertSessionHasErrors('accountable');
    }

    public function test_it_equipment_sets_keep_their_assigned_components(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->staff('Aileen', 'C.', 'Litonjua', User::EMPLOYMENT_PERMANENT);
        $this->staff('Alice', 'B.', 'Mataia', User::EMPLOYMENT_PERMANENT);

        $this->actingAs($admin)->post('/inventory', [
            'item_name' => 'Desktop Set',
            'category' => 'IT Equipment',
            'quantity' => 1,
            'unit' => 'Set',
            'accountable' => 'Aileen C. Litonjua',
            'item_condition' => 'Serviceable',
            'components' => [
                ['name' => 'Monitor', 'accountable' => 'Alice B. Mataia'],
                ['name' => 'Keyboard', 'accountable' => ''],
                ['name' => '', 'accountable' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $set = \App\Models\InventoryItem::where('item_name', 'Desktop Set')->firstOrFail();
        $this->assertSame(['Monitor', 'Keyboard'], $set->components->pluck('name')->all());
        $this->assertSame('Alice B. Mataia', $set->components->first()->accountable);

        // Changing the unit so it is no longer a set removes the components.
        $this->actingAs($admin)->put('/inventory/'.$set->id, [
            'item_name' => 'Desktop Set',
            'category' => 'IT Equipment',
            'quantity' => 1,
            'unit' => 'pc',
            'accountable' => 'Aileen C. Litonjua',
            'item_condition' => 'Serviceable',
            'components' => [['name' => 'Monitor', 'accountable' => '']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $set->fresh()->components()->count());
    }

    public function test_inventory_can_be_filtered_by_accountable_and_co_accountable(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        \App\Models\InventoryItem::create(['item_name' => 'Laptop A', 'category' => 'IT Equipment', 'quantity' => 1, 'item_condition' => 'Serviceable',
            'accountable' => 'Aileen C. Litonjua', 'co_accountable' => 'Rowena G. Manalili']);
        \App\Models\InventoryItem::create(['item_name' => 'Chair B', 'category' => 'Furniture', 'quantity' => 4, 'item_condition' => 'Serviceable',
            'accountable' => 'Alice B. Mataia']);

        $this->actingAs($admin)->get('/inventory?accountable='.urlencode('Aileen C. Litonjua'))
            ->assertOk()->assertSee('Laptop A')->assertDontSee('Chair B');

        $this->actingAs($admin)->get('/inventory?co_accountable='.urlencode('Rowena G. Manalili'))
            ->assertOk()->assertSee('Laptop A')->assertDontSee('Chair B');
    }

    public function test_inventory_shows_a_tile_per_category_and_a_print_page(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        \App\Models\InventoryItem::create(['item_name' => 'Printer', 'category' => 'Office Equipment', 'quantity' => 2, 'unit_cost' => 1000, 'item_condition' => 'Serviceable']);
        \App\Models\InventoryItem::create(['item_name' => 'Desk', 'category' => 'Furniture', 'quantity' => 1, 'unit_cost' => 500, 'item_condition' => 'Serviceable']);

        $this->actingAs($user)->get('/inventory')->assertOk()
            ->assertSee('stat--category', false)->assertSee('Office Equipment')->assertSee('Furniture');

        $this->actingAs($user)->get('/inventory/print?category=Furniture')->assertOk()
            ->assertSee('Desk')->assertDontSee('Printer');
    }

    /** An active account that is labeled Permanent Employee or Contract of Service. */
    private function staff(string $first, ?string $middle, string $last, ?string $type): User
    {
        return User::factory()->create([
            'first_name' => $first, 'middle_name' => $middle, 'last_name' => $last,
            'role' => User::ROLE_USER, 'employment_type' => $type,
        ]);
    }

    public function test_accounts_can_be_labeled_permanent_employee_or_contract_of_service(): void
    {
        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $payload = fn (array $extra = []) => array_merge([
            'first_name' => 'Ana', 'last_name' => 'Reyes', 'email' => 'ana@example.com', 'role' => 'user',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!',
        ], $extra);

        $this->actingAs($super)->post('/accounts', $payload(['employment_type' => 'permanent']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'ana@example.com', 'employment_type' => 'permanent']);

        // Only the two labels are accepted, and it can be left empty.
        $this->actingAs($super)->post('/accounts', $payload(['email' => 'x@example.com', 'employment_type' => 'intern']))->assertSessionHasErrors('employment_type');
        $this->actingAs($super)->post('/accounts', $payload(['email' => 'blank@example.com', 'first_name' => 'Blank']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'blank@example.com', 'employment_type' => null]);

        $ana = User::where('email', 'ana@example.com')->firstOrFail();
        $this->actingAs($super)->put('/accounts/'.$ana->id, [
            'first_name' => 'Ana', 'last_name' => 'Reyes', 'email' => 'ana@example.com', 'role' => 'user', 'employment_type' => 'contract_of_service',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Contract of Service', $ana->fresh()->employment_label);

        // The list shows the label and can be sorted by it.
        $this->actingAs($super)->get('/accounts')->assertOk()
            ->assertSee('Contract of Service')->assertSee('Not set')->assertSee('sort=employment', false)->assertSee('Employment type');
        $this->actingAs($super)->get('/accounts?sort=employment&direction=asc')->assertOk();
    }

    public function test_inventory_names_come_from_the_account_employment_type(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = $this->staff('Juan', 'D.', 'Dela Cruz', User::EMPLOYMENT_PERMANENT);
        $this->staff('Pedro', null, 'Reyes', User::EMPLOYMENT_CONTRACT);
        $this->staff('Nora', null, 'Unlabeled', null);
        $gone = $this->staff('Gone', null, 'Person', User::EMPLOYMENT_PERMANENT);
        $gone->delete();

        $this->assertSame(['Juan D. Dela Cruz'], User::inventoryNames(User::EMPLOYMENT_PERMANENT));
        $this->assertSame(['Pedro Reyes'], User::inventoryNames(User::EMPLOYMENT_CONTRACT));

        // The form lists the Permanent Employees under Accountable and Contract of Service under Co-Accountable.
        $page = $this->actingAs($admin)->get('/inventory')->assertOk();
        $page->assertSee('Juan D. Dela Cruz')->assertSee('Pedro Reyes')
            ->assertDontSee('Unlabeled')->assertDontSee('Gone Person')
            ->assertDontSee('Manage people');

        $item = fn (array $extra) => array_merge(['item_name' => 'Monitor', 'category' => 'IT Equipment', 'quantity' => 1, 'item_condition' => 'Serviceable'], $extra);

        $this->actingAs($admin)->post('/inventory', $item(['accountable' => 'Juan D. Dela Cruz', 'co_accountable' => 'Pedro Reyes']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_items', ['item_name' => 'Monitor', 'accountable' => 'Juan D. Dela Cruz', 'co_accountable' => 'Pedro Reyes']);

        // Each name only fits its own box; unlabeled and deleted accounts cannot be chosen.
        $this->actingAs($admin)->post('/inventory', $item(['accountable' => 'Pedro Reyes']))->assertSessionHasErrors('accountable');
        $this->actingAs($admin)->post('/inventory', $item(['co_accountable' => 'Juan D. Dela Cruz']))->assertSessionHasErrors('co_accountable');
        $this->actingAs($admin)->post('/inventory', $item(['accountable' => 'Nora Unlabeled']))->assertSessionHasErrors('accountable');
        $this->actingAs($admin)->post('/inventory', $item(['accountable' => 'Gone Person']))->assertSessionHasErrors('accountable');

        // Parts of a set can go to either kind of person.
        $this->actingAs($admin)->post('/inventory', $item(['item_name' => 'Desktop Set', 'unit' => 'Set', 'components' => [
            ['name' => 'Monitor', 'accountable' => 'Pedro Reyes'], ['name' => 'Mouse', 'accountable' => 'Juan D. Dela Cruz'],
        ]]))->assertSessionHasNoErrors();

        // Changing the label of an account only affects new choices: the record keeps its name.
        $employee->update(['employment_type' => null]);
        $record = \App\Models\InventoryItem::where('item_name', 'Monitor')->firstOrFail();
        $this->actingAs($admin)->put('/inventory/'.$record->id, $item(['accountable' => 'Juan D. Dela Cruz', 'co_accountable' => 'Pedro Reyes', 'remarks' => 'checked']))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/inventory', $item(['item_name' => 'Webcam', 'accountable' => 'Juan D. Dela Cruz']))->assertSessionHasErrors('accountable');

        // The old "Manage people" page and its routes are gone.
        $this->assertContains($this->actingAs($admin)->post('/inventory/people', ['name' => 'Someone', 'type' => 'accountable'])->getStatusCode(), [404, 405]);
    }

    public function test_contractors_come_from_accounts_that_have_an_id_number(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $contractor = User::factory()->create([
            'first_name' => 'Zharen May', 'middle_name' => 'Zalamea', 'last_name' => 'Borja', 'id_number' => '21-0126',
        ]);
        $noId = User::factory()->create(['first_name' => 'No', 'last_name' => 'Id']);

        $this->assertSame('21-0126 | Borja, Zharen May Z.', $contractor->contractor_label);
        $this->assertSame('Zharen May Zalamea Borja', $contractor->name);

        // The upload form lists only accounts with an ID number, written as "ID | Last, First M."
        $this->actingAs($admin)->get('/contracts/rfp')->assertOk()
            ->assertSee('21-0126 | Borja, Zharen May Z.')
            ->assertDontSee('Id, No')
            ->assertDontSee('Manage service contractors');

        $payload = fn (array $extra = []) => array_merge([
            'request_type' => 'renewal',
            'contractor_user_id' => $contractor->id,
            'year' => 2026,
            'period_from' => '2026-02-01',
            'period_to' => '2026-06-30',
            'files' => [UploadedFile::fake()->create('rfp.pdf', 10, 'application/pdf')],
        ], $extra);

        // An account without an ID number (or a made-up one) cannot be used as a contractor.
        $this->actingAs($admin)->post('/contracts/rfp', $payload(['contractor_user_id' => $noId->id]))->assertSessionHasErrors('contractor_user_id');
        $this->actingAs($admin)->post('/contracts/rfp', $payload(['contractor_user_id' => 9999]))->assertSessionHasErrors('contractor_user_id');

        \App\Models\ContractPosition::create(['name' => 'Research Assistant']);
        $this->actingAs($admin)->post('/contracts/rfp', $payload(['position' => 'Not Listed']))->assertSessionHasErrors('position');
        $this->actingAs($admin)->post('/contracts/rfp', $payload(['position' => 'Research Assistant']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('documents', [
            'category' => 'rfp', 'contractor_user_id' => $contractor->id, 'contractor_id_number' => '21-0126',
            'contractor_name' => 'Borja, Zharen May Z.', 'position' => 'Research Assistant',
        ]);

        // The list shows the contractor name in bold, the ID number in its own column, and has no File column.
        $this->actingAs($admin)->get('/contracts/rfp')->assertOk()
            ->assertSee('<strong>Borja, Zharen May Z.</strong>', false)
            ->assertSee('<td class="nowrap">21-0126</td>', false)
            ->assertSee('ID Number')
            ->assertDontSee('<th>File</th>', false)
            ->assertDontSee('<th>ID No.</th>', false);

        // The contractor filter and search both work with the account.
        $row = '<td class="nowrap">21-0126</td>';
        $this->actingAs($admin)->get('/contracts/rfp?contractor='.$contractor->id)->assertOk()->assertSee($row, false);
        $this->actingAs($admin)->get('/contracts/rfp?q=21-0126')->assertOk()->assertSee($row, false);
        $this->actingAs($admin)->get('/contracts/rfp?q=Nobody')->assertOk()->assertDontSee($row, false);

        // The upload form shows the heading for its tab.
        $this->actingAs($admin)->get('/contracts/contract')->assertOk()->assertSee('Add SC Contract (Scanned)');
        $this->actingAs($admin)->get('/contracts/rfp')->assertOk()->assertSee('Add Request for Personnel (RFP)');
    }

    public function test_settings_positions_are_for_administrators_only(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($member)->get('/settings/positions')->assertForbidden();
        $this->actingAs($member)->post('/settings/positions', ['name' => 'Analyst'])->assertForbidden();
        $this->actingAs($member)->get('/')->assertOk()->assertDontSee('/settings/positions');

        $this->actingAs($admin)->get('/')->assertOk()->assertSee('/settings/positions');
        $this->actingAs($superAdmin)->get('/settings/positions')->assertOk()->assertSee('Add Position');

        $this->actingAs($admin)->post('/settings/positions', ['name' => 'Research  Assistant'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contract_positions', ['name' => 'Research Assistant']);
        $this->actingAs($admin)->post('/settings/positions', ['name' => 'research assistant'])->assertSessionHasErrors('name');

        $position = \App\Models\ContractPosition::where('name', 'Research Assistant')->firstOrFail();
        $this->actingAs($member)->delete('/settings/positions/'.$position->id)->assertForbidden();
        $this->actingAs($admin)->delete('/settings/positions/'.$position->id)->assertRedirect();
        $this->assertDatabaseMissing('contract_positions', ['name' => 'Research Assistant']);
    }

    public function test_accounts_have_name_parts_and_an_id_number(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)->post('/accounts', [
            'first_name' => 'Zharen  May', 'middle_name' => 'Zalamea', 'last_name' => 'Borja', 'id_number' => '21-0126',
            'email' => 'zharen@example.com', 'role' => 'user', 'password' => 'Password123!', 'password_confirmation' => 'Password123!',
        ])->assertSessionHasNoErrors();

        $account = User::where('email', 'zharen@example.com')->firstOrFail();
        $this->assertSame('Zharen May Zalamea Borja', $account->name);
        $this->assertSame('21-0126', $account->id_number);

        // First and last name are required; the ID number must be unique.
        $this->actingAs($superAdmin)->post('/accounts', [
            'first_name' => '', 'last_name' => '', 'email' => 'x@example.com', 'role' => 'user',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors(['first_name', 'last_name']);
        $this->actingAs($superAdmin)->post('/accounts', [
            'first_name' => 'Other', 'last_name' => 'Person', 'id_number' => '21-0126', 'email' => 'other@example.com', 'role' => 'user',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors('id_number');

        // Editing rebuilds the full name.
        $this->actingAs($superAdmin)->put('/accounts/'.$account->id, [
            'first_name' => 'Zharen May', 'middle_name' => 'Zalamea', 'last_name' => 'Borja-Cruz', 'id_number' => '21-0126',
            'email' => 'zharen@example.com', 'role' => 'user',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Zharen May Zalamea Borja-Cruz', $account->fresh()->name);

        // The sidebar footer shows the first and last name only.
        $this->actingAs($account->fresh())->get('/')->assertOk()
            ->assertSee('<strong>Zharen May Borja-Cruz</strong>', false);
    }

    private function grantProjects(User $user, ?array $codes = null): void
    {
        foreach ($codes ?? array_keys(config('sed.projects')) as $code) {
            \App\Models\UserProject::create(['user_id' => $user->id, 'project_code' => $code]);
        }
    }

    private function contractFor(User $contractor, array $overrides = []): \App\Models\Document
    {
        Storage::disk('local')->put('documents/contract/test.pdf', 'pdf');

        return \App\Models\Document::create(array_merge([
            'module' => 'contract',
            'category' => 'rfp',
            'title' => 'Scanned file',
            'contractor_name' => $contractor->contractor_name,
            'contractor_user_id' => $contractor->id,
            'contractor_id_number' => $contractor->id_number,
            'year' => 2026,
            'original_name' => 'scan.pdf',
            'path' => 'documents/contract/test.pdf',
            'extension' => 'pdf',
            'size' => 3,
        ], $overrides));
    }

    public function test_project_access_is_assigned_per_account(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);
        $this->grantProjects($member, ['TSE-100-000']);
        $this->grantProjects($admin, ['TSE-100-000']);

        $this->actingAs($member)->get('/projects')->assertRedirect('/projects/TSE-100-000/protocol');
        $this->actingAs($member)->get('/projects/TSE-100-000/protocol')->assertOk()
            ->assertSee('TSE-100-000 | Statistical Series on the Rice Economy', false)
            ->assertDontSee('TSE-300-000 | Policy Research and Advocacy', false);
        $this->actingAs($member)->get('/projects/TSE-300-000/protocol')->assertForbidden();

        $nobody = User::factory()->create(['role' => User::ROLE_USER]);
        $this->actingAs($nobody)->get('/projects')->assertOk()->assertSee('No projects assigned yet');

        // An Administrator can only add files to the projects they were given.
        $this->actingAs($admin)->post('/projects/TSE-200-000/ppmp/files', [
            'title' => 'PPMP 2026', 'year' => 2026,
                'files' => [UploadedFile::fake()->create('ppmp.pdf', 10, 'application/pdf')],
        ])->assertForbidden();

        // Files of a project that was not assigned cannot be opened either.
        Storage::disk('local')->put('documents/project/other.pdf', 'pdf');
        $document = \App\Models\Document::create([
            'module' => 'project', 'project_code' => 'TSE-300-000', 'category' => 'protocol', 'title' => 'Other',
            'original_name' => 'other.pdf', 'path' => 'documents/project/other.pdf', 'extension' => 'pdf', 'size' => 3,
        ]);
        $this->actingAs($member)->get('/documents/'.$document->id.'/download')->assertForbidden();
        $this->actingAs($superAdmin)->get('/documents/'.$document->id.'/download')->assertOk();
    }

    public function test_super_administrators_assign_projects_in_account_management(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)->post('/accounts', [
            'first_name' => 'Ana', 'last_name' => 'Reyes', 'email' => 'ana@sed.local', 'role' => User::ROLE_USER,
            'password' => 'Str0ngPassw0rd!', 'password_confirmation' => 'Str0ngPassw0rd!',
            'projects' => ['TSE-000-000', 'TSE-200-000'],
        ])->assertSessionHasNoErrors();

        $ana = User::where('email', 'ana@sed.local')->firstOrFail();
        $this->assertSame(['TSE-000-000', 'TSE-200-000'], $ana->accessibleProjectCodes());

        $this->actingAs($superAdmin)->put('/accounts/'.$ana->id, [
            'first_name' => 'Ana', 'last_name' => 'Reyes', 'email' => 'ana@sed.local', 'role' => User::ROLE_USER,
            'projects' => ['TSE-100-000'],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['TSE-100-000'], $ana->fresh()->accessibleProjectCodes());

        $this->actingAs($superAdmin)->put('/accounts/'.$ana->id, [
            'first_name' => 'Ana', 'last_name' => 'Reyes', 'email' => 'ana@sed.local', 'role' => User::ROLE_USER,
            'projects' => ['NOT-A-PROJECT'],
        ])->assertSessionHasErrors('projects.0');

        $this->assertCount(4, $superAdmin->accessibleProjectCodes());
    }

    public function test_a_user_only_sees_their_own_contracts(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $mine = User::factory()->create(['role' => User::ROLE_USER, 'first_name' => 'Zharen', 'last_name' => 'Borja', 'id_number' => '21-0126']);
        $other = User::factory()->create(['role' => User::ROLE_USER, 'first_name' => 'Other', 'last_name' => 'Person', 'id_number' => '22-0001']);

        $ownFile = $this->contractFor($mine);
        $othersFile = $this->contractFor($other);

        $this->actingAs($mine)->get('/contracts/rfp')->assertOk()
            ->assertSee('Borja, Zharen')
            ->assertDontSee('Person, Other');

        $this->actingAs($mine)->get('/documents/'.$ownFile->id.'/download')->assertOk();
        $this->actingAs($mine)->get('/documents/'.$othersFile->id.'/preview')->assertForbidden();

        $this->actingAs($admin)->get('/contracts/rfp')->assertOk()
            ->assertSee('Borja, Zharen')
            ->assertSee('Person, Other');
    }

    public function test_profile_shows_the_id_number_and_position_of_the_latest_contract(): void
    {
        Storage::fake('local');
        $mine = User::factory()->create(['role' => User::ROLE_USER, 'first_name' => 'Zharen', 'last_name' => 'Borja', 'id_number' => '21-0126']);

        $this->contractFor($mine, ['category' => 'contract', 'position' => 'Research Assistant', 'year' => 2025, 'period_from' => '2025-01-01', 'period_to' => '2025-12-31']);
        $this->contractFor($mine, ['category' => 'contract', 'position' => 'Senior Research Assistant', 'year' => 2026, 'period_from' => '2026-01-01', 'period_to' => '2026-12-31']);

        $this->actingAs($mine)->get('/profile')->assertOk()
            ->assertSee('21-0126')
            ->assertSee('Senior Research Assistant')
            ->assertDontSee('<dd>Research Assistant</dd>', false);
    }

    public function test_contract_list_can_be_sorted_by_clicking_headers(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        foreach (['Charlie', 'Alpha', 'Bravo'] as $name) {
            $this->contractFor(User::factory()->create([
                'role' => User::ROLE_USER, 'first_name' => 'Test', 'last_name' => $name, 'id_number' => 'ID-'.$name,
            ]));
        }

        $this->actingAs($admin)->get('/contracts/rfp?sort=contractor&direction=asc')->assertOk()
            ->assertSeeInOrder(['Alpha, Test', 'Bravo, Test', 'Charlie, Test']);
        $this->actingAs($admin)->get('/contracts/rfp?sort=contractor&direction=desc')->assertOk()
            ->assertSeeInOrder(['Charlie, Test', 'Bravo, Test', 'Alpha, Test']);
        $this->actingAs($admin)->get('/contracts/rfp?sort=id&direction=asc')->assertOk()
            ->assertSeeInOrder(['ID-Alpha', 'ID-Bravo', 'ID-Charlie']);
    }

    public function test_service_contract_buttons_are_purple_and_green(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $contractor = User::factory()->create(['first_name' => 'Ana', 'last_name' => 'Reyes', 'id_number' => '22-0001']);
        $this->contractFor($contractor);

        $this->actingAs($admin)->get('/contracts/rfp')->assertOk()
            ->assertSee('btn btn--preview btn--sm', false)
            ->assertSee('btn btn--download btn--sm', false)
            ->assertSee('data-select-all', false)
            ->assertSee('data-select-item', false);
    }

    public function test_project_titles_can_be_added_and_edited_in_settings(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($member)->get('/settings/projects')->assertForbidden();
        $this->actingAs($member)->post('/settings/projects', ['code' => 'TSE-400-000', 'title' => 'New'])->assertForbidden();

        $this->actingAs($admin)->get('/settings/projects')->assertOk()
            ->assertSee('Statistical Series on the Rice Economy');

        // Save a new project, its code is stored in capitals and must be unique.
        $this->actingAs($admin)->post('/settings/projects', ['code' => 'tse-400-000', 'title' => '  Farm   Mechanization  '])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('projects', ['code' => 'TSE-400-000', 'title' => 'Farm Mechanization']);
        $this->actingAs($admin)->post('/settings/projects', ['code' => 'TSE-400-000', 'title' => 'Again'])->assertSessionHasErrors('code');
        $this->actingAs($admin)->post('/settings/projects', ['code' => 'bad code!', 'title' => 'x'])->assertSessionHasErrors('code');

        // Edit the title: Project Management uses it straight away and the code stays the same.
        $project = \App\Models\Project::where('code', 'TSE-400-000')->firstOrFail();
        $this->actingAs($admin)->put('/settings/projects/'.$project->id, ['title' => 'Farm Mechanization and Postharvest'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->put('/settings/projects/'.$project->id, ['title' => ''])->assertSessionHasErrors('title');

        $this->grantProjects($admin, ['TSE-400-000']);
        $this->actingAs($admin)->get('/projects/TSE-400-000/protocol')->assertOk()
            ->assertSee('TSE-400-000 | Farm Mechanization and Postharvest', false);
    }

    public function test_account_management_can_be_sorted_by_the_headers(): void
    {
        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'first_name' => 'Mid', 'last_name' => 'Mmm', 'email' => 'mmm@example.com']);
        User::factory()->create(['role' => User::ROLE_USER, 'first_name' => 'Al', 'last_name' => 'Aaa', 'email' => 'zzz@example.com', 'id_number' => '20-0002']);
        User::factory()->create(['role' => User::ROLE_ADMIN, 'first_name' => 'Zed', 'last_name' => 'Zzz', 'email' => 'aaa@example.com', 'id_number' => '20-0001']);

        // Without a chosen sort: Super Administrators first, then Administrators, then Users.
        $this->actingAs($super)->get('/accounts')->assertOk()
            ->assertSee('sort=email', false)
            ->assertSeeInOrder(['Mid Mmm', 'Zed Zzz', 'Al Aaa']);
        $this->actingAs($super)->get('/accounts?sort=name&direction=asc')->assertOk()
            ->assertSeeInOrder(['Al Aaa', 'Mid Mmm', 'Zed Zzz']);
        $this->actingAs($super)->get('/accounts?sort=name&direction=desc')->assertOk()
            ->assertSeeInOrder(['Zed Zzz', 'Mid Mmm', 'Al Aaa']);
        $this->actingAs($super)->get('/accounts?sort=email&direction=asc')->assertOk()
            ->assertSeeInOrder(['aaa@example.com', 'mmm@example.com', 'zzz@example.com']);
        $this->actingAs($super)->get('/accounts?sort=id&direction=asc')->assertOk()
            ->assertSeeInOrder(['20-0001', '20-0002']);
        $this->actingAs($super)->get('/accounts?sort=role&direction=asc')->assertOk()
            ->assertSeeInOrder(['Super Administrator', 'Administrator', 'User']);
    }

    public function test_selected_contracts_download_as_a_zip(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $ana = User::factory()->create(['role' => User::ROLE_USER, 'first_name' => 'Ana', 'last_name' => 'Reyes', 'id_number' => '22-0001']);
        $ben = User::factory()->create(['role' => User::ROLE_USER, 'first_name' => 'Ben', 'last_name' => 'Cruz', 'id_number' => '22-0002']);

        $first = $this->contractFor($ana);
        $second = $this->contractFor($ana, ['path' => 'documents/contract/second.pdf']);
        Storage::disk('local')->put('documents/contract/second.pdf', 'pdf2');
        $others = $this->contractFor($ben, ['path' => 'documents/contract/ben.pdf', 'original_name' => 'ben.pdf']);
        Storage::disk('local')->put('documents/contract/ben.pdf', 'pdf3');

        // Nothing ticked is refused.
        $this->actingAs($admin)->post('/contracts/rfp/download', [])->assertSessionHasErrors('ids');

        // Two files with the same name from one contractor both end up in the ZIP.
        $response = $this->actingAs($admin)->post('/contracts/rfp/download', ['ids' => [$first->id, $second->id, $others->id]]);
        $response->assertOk()->assertHeader('content-type', 'application/zip');

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();
        sort($names);

        $this->assertSame([
            '22-0001 Reyes, Ana - 2026 - scan (2).pdf',
            '22-0001 Reyes, Ana - 2026 - scan.pdf',
            '22-0002 Cruz, Ben - 2026 - ben.pdf',
        ], $names);

        // A plain User can only get their own files, and files of another tab are left out.
        $ownOnly = $this->actingAs($ana)->post('/contracts/rfp/download', ['ids' => [$first->id, $others->id]]);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($ownOnly->baseResponse->getFile()->getPathname()));
        $this->assertSame(1, $zip->numFiles);
        $zip->close();

        $this->actingAs($ana)->post('/contracts/rfp/download', ['ids' => [$others->id]])->assertSessionHasErrors('ids');
        $this->actingAs($admin)->post('/contracts/contract/download', ['ids' => [$first->id]])->assertSessionHasErrors('ids');
    }

    public function test_project_code_can_be_edited_and_files_and_access_follow_it(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->grantProjects($admin, ['TSE-300-000']);
        $this->actingAs($admin)->post('/projects/TSE-300-000/protocol/files', [
            'files' => [UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf')],
        ])->assertSessionHasNoErrors();

        $project = \App\Models\Project::where('code', 'TSE-300-000')->firstOrFail();

        // A code that is taken or badly written is refused.
        $this->actingAs($admin)->put('/settings/projects/'.$project->id, ['code' => 'TSE-100-000', 'title' => 'x'])->assertSessionHasErrors('code');
        $this->actingAs($admin)->put('/settings/projects/'.$project->id, ['code' => 'no spaces', 'title' => 'x'])->assertSessionHasErrors('code');

        $this->actingAs($admin)->put('/settings/projects/'.$project->id, ['code' => 'tse-350-000', 'title' => 'Policy Research'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projects', ['code' => 'TSE-350-000', 'title' => 'Policy Research']);
        $this->assertDatabaseMissing('projects', ['code' => 'TSE-300-000']);
        $this->assertDatabaseHas('documents', ['project_code' => 'TSE-350-000', 'original_name' => 'plan.pdf']);
        $this->assertDatabaseMissing('documents', ['project_code' => 'TSE-300-000']);
        $this->assertDatabaseHas('user_projects', ['user_id' => $admin->id, 'project_code' => 'TSE-350-000']);

        // The new code opens, the old one is gone.
        $this->actingAs($admin)->get('/projects/TSE-350-000/protocol')->assertOk()->assertSee('plan');
        $this->actingAs($admin)->get('/projects/TSE-300-000/protocol')->assertNotFound();
    }

    public function test_ppmp_files_need_a_title_and_a_year(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->grantProjects($admin, ['TSE-100-000']);
        $file = fn () => [UploadedFile::fake()->create('ppmp.pdf', 10, 'application/pdf')];

        $this->actingAs($admin)->post('/projects/TSE-100-000/ppmp/files', ['files' => $file()])
            ->assertSessionHasErrors(['title', 'year']);
        $this->actingAs($admin)->post('/projects/TSE-100-000/ppmp/files', ['title' => 'PPMP', 'year' => 1800, 'files' => $file()])
            ->assertSessionHasErrors('year');

        $this->actingAs($admin)->post('/projects/TSE-100-000/ppmp/files', ['title' => 'Annual PPMP', 'year' => 2027, 'files' => $file()])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('documents', ['project_code' => 'TSE-100-000', 'category' => 'ppmp', 'title' => 'Annual PPMP', 'year' => 2027]);

        // The form shows Title and PPMP Year before the file, and the list shows the year; other tabs stay as they were.
        $this->actingAs($admin)->get('/projects/TSE-100-000/ppmp')->assertOk()
            ->assertSeeInOrder(['name="title"', 'name="year"', 'name="files[]"'], false)
            ->assertSee('PPMP Year')
            ->assertSee('Annual PPMP');
        $this->actingAs($admin)->get('/projects/TSE-100-000/protocol')->assertOk()
            ->assertDontSee('PPMP Year')
            ->assertDontSee('name="title"', false);

        // Other tabs do not ask for a title or a year.
        $this->actingAs($admin)->post('/projects/TSE-100-000/protocol/files', ['files' => $file()])->assertSessionHasNoErrors();
    }

    public function test_about_page_names_the_system_developer(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)->get('/about')->assertOk()
            ->assertSee('System Developer:')
            ->assertSee('Grandeur S. Cargamento')
            ->assertSee('Project Titles')
            ->assertSee('Download selected (ZIP)');
    }

    public function test_contract_and_inventory_lists_have_rows_per_page_choices(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $contractor = User::factory()->create(['first_name' => 'Zharen', 'last_name' => 'Borja', 'id_number' => '21-0126']);

        foreach (range(1, 12) as $number) {
            $this->contractFor($contractor, ['title' => 'File '.$number]);
            \App\Models\InventoryItem::create([
                'item_name' => 'Item '.$number, 'category' => 'Office Equipment', 'quantity' => 1, 'item_condition' => 'Serviceable',
            ]);
        }

        // Ten rows by default, 20 / 50 / 100 on request, and anything else falls back to ten.
        $this->assertSame(10, substr_count($this->actingAs($admin)->get('/contracts/rfp')->assertOk()->getContent(), 'data-ext="'));
        $this->assertSame(12, substr_count($this->actingAs($admin)->get('/contracts/rfp?per_page=20')->getContent(), 'data-ext="'));
        $this->assertSame(10, substr_count($this->actingAs($admin)->get('/contracts/rfp?per_page=7')->getContent(), 'data-ext="'));

        $this->assertSame(10, substr_count($this->actingAs($admin)->get('/inventory')->assertOk()->getContent(), 'data-resource-edit="inventory-modal"'));
        $this->assertSame(12, substr_count($this->actingAs($admin)->get('/inventory?per_page=50')->getContent(), 'data-resource-edit="inventory-modal"'));
        $this->actingAs($admin)->get('/inventory')->assertSee('Rows per page');
    }

    public function test_inventory_shows_last_updated_and_the_property_map(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $set = \App\Models\InventoryItem::create([
            'item_name' => 'Desktop Set', 'category' => 'IT Equipment', 'unit' => 'Set', 'quantity' => 1, 'item_condition' => 'Serviceable',
        ]);
        \Illuminate\Support\Facades\DB::table('inventory_items')->where('id', $set->id)->update(['updated_at' => '2020-01-01 08:00:00']);

        $this->actingAs($admin)->get('/inventory')->assertOk()
            ->assertSeeInOrder(['Acquired', 'Last updated'])
            ->assertSee('Jan 01, 2020')
            ->assertSee('Download map')
            ->assertSee('sed-property-map.png');

        // Changing only the parts of a set also moves the date.
        $this->actingAs($admin)->put('/inventory/'.$set->id, [
            'item_name' => 'Desktop Set', 'category' => 'IT Equipment', 'unit' => 'Set', 'quantity' => 1, 'item_condition' => 'Serviceable',
            'components' => [['name' => 'Monitor', 'accountable' => '']],
        ])->assertSessionHasNoErrors();

        $this->assertGreaterThan(2020, $set->fresh()->updated_at->year);
        $this->assertFileExists(public_path('images/sed-property-map.png'));
    }

    public function test_deleted_contracts_can_be_restored(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);
        $contractor = User::factory()->create(['first_name' => 'Zharen', 'last_name' => 'Borja', 'id_number' => '21-0126']);
        $contract = $this->contractFor($contractor, ['title' => 'Signed scan']);

        // Only a Super Administrator deletes, and the file itself is kept.
        $this->actingAs($admin)->delete('/documents/'.$contract->id)->assertForbidden();
        $this->actingAs($superAdmin)->delete('/documents/'.$contract->id)->assertRedirect();
        $this->assertSoftDeleted('documents', ['id' => $contract->id]);
        Storage::disk('local')->assertExists('documents/contract/test.pdf');

        // It is gone from the list but offered in the Restore window.
        $this->actingAs($admin)->get('/contracts/rfp')->assertOk()
            ->assertSee('Restore deleted RFP')
            ->assertSee('Borja, Zharen')
            ->assertSee('scan.pdf');

        $this->actingAs($member)->post('/documents/'.$contract->id.'/restore')->assertForbidden();
        $this->actingAs($admin)->post('/documents/'.$contract->id.'/restore')->assertRedirect();
        $this->assertNotSoftDeleted('documents', ['id' => $contract->id]);

        // Project files are not restorable: deleting one removes it for good.
        Storage::disk('local')->put('documents/project/gone.pdf', 'pdf');
        $projectFile = \App\Models\Document::create([
            'module' => 'project', 'project_code' => 'TSE-000-000', 'category' => 'protocol', 'title' => 'Gone',
            'original_name' => 'gone.pdf', 'path' => 'documents/project/gone.pdf', 'extension' => 'pdf', 'size' => 3,
        ]);
        $this->actingAs($superAdmin)->delete('/documents/'.$projectFile->id)->assertRedirect();
        $this->assertDatabaseMissing('documents', ['id' => $projectFile->id]);
        Storage::disk('local')->assertMissing('documents/project/gone.pdf');
        $this->actingAs($admin)->post('/documents/'.$projectFile->id.'/restore')->assertNotFound();
    }

    public function test_account_pages_use_the_inactive_accounts_label(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)->get('/accounts')->assertOk()->assertSee('Inactive accounts')->assertDontSee('Inactive List');
        $this->actingAs($superAdmin)->get('/accounts/inactive')->assertOk()->assertSee('Inactive accounts')->assertDontSee('Inactive List');
    }

    public function test_an_rfp_starts_with_its_type_and_only_renewals_and_replacements_need_a_contractor(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $contractor = User::factory()->create(['first_name' => 'Ana', 'last_name' => 'Reyes', 'id_number' => '22-0001']);
        $file = fn () => [UploadedFile::fake()->create('rfp.pdf', 10, 'application/pdf')];
        $base = ['year' => 2026, 'period_from' => '2026-02-01', 'period_to' => '2026-06-30'];

        // The type is required first, and must be one of the three.
        $this->actingAs($admin)->post('/contracts/rfp', $base + ['contractor_user_id' => $contractor->id, 'files' => $file()])->assertSessionHasErrors('request_type');
        $this->actingAs($admin)->post('/contracts/rfp', $base + ['request_type' => 'promotion', 'files' => $file()])->assertSessionHasErrors('request_type');

        // Renewal and Replacement need a service contractor.
        foreach (['renewal', 'replacement'] as $type) {
            $this->actingAs($admin)->post('/contracts/rfp', $base + ['request_type' => $type, 'files' => $file()])->assertSessionHasErrors('contractor_user_id');
            $this->actingAs($admin)->post('/contracts/rfp', $base + ['request_type' => $type, 'contractor_user_id' => $contractor->id, 'files' => $file()])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('documents', ['category' => 'rfp', 'request_type' => $type, 'contractor_user_id' => $contractor->id]);
        }

        // A New Vacancy has no contractor: none is needed, and one that is sent anyway is ignored.
        $this->actingAs($admin)->post('/contracts/rfp', $base + ['request_type' => 'new_vacancy', 'position' => null, 'files' => $file()])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/contracts/rfp', $base + ['request_type' => 'new_vacancy', 'contractor_user_id' => $contractor->id, 'files' => $file()])->assertSessionHasNoErrors();
        $this->assertSame(2, \App\Models\Document::where('request_type', 'new_vacancy')->whereNull('contractor_user_id')->whereNull('contractor_name')->count());

        // The Contract tab is unchanged: no type, and a contractor is always required.
        $this->actingAs($admin)->post('/contracts/contract', $base + ['files' => $file()])->assertSessionHasErrors('contractor_user_id');
        $this->actingAs($admin)->post('/contracts/contract', $base + ['contractor_user_id' => $contractor->id, 'request_type' => 'renewal', 'files' => $file()])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('documents', ['category' => 'contract', 'request_type' => null, 'contractor_user_id' => $contractor->id]);

        // The RFP form asks for the type first, then the contractor (off until a type is chosen), position, year and RFP period.
        $this->actingAs($admin)->get('/contracts/rfp')->assertOk()
            ->assertSeeInOrder(['name="request_type"', 'name="contractor_user_id"', 'name="position"', 'name="year"', 'name="period_from"'], false)
            ->assertSeeInOrder(['data-contractor-select', 'disabled'], false)
            ->assertSee('RFP period — From')
            ->assertDontSee('Contract period');
        $this->actingAs($admin)->get('/contracts/contract')->assertOk()
            ->assertDontSee('name="request_type"', false)
            ->assertSee('Contract period — From');

        // The list shows the type, a New Vacancy has no contractor, and the type can be filtered and sorted.
        $this->actingAs($admin)->get('/contracts/rfp')->assertOk()
            ->assertSee('badge--request-new_vacancy', false)->assertSee('badge--request-renewal', false)->assertSee('All types');
        $this->actingAs($admin)->get('/contracts/rfp?request_type=new_vacancy')->assertOk()
            ->assertSee('badge--request-new_vacancy', false)->assertDontSee('badge--request-renewal', false);
        $this->actingAs($admin)->get('/contracts/rfp?sort=request&direction=asc')->assertOk();

        // New Vacancy files can still be ticked and downloaded as a ZIP.
        $ids = \App\Models\Document::where('request_type', 'new_vacancy')->pluck('id')->all();
        $response = $this->actingAs($admin)->post('/contracts/rfp/download', ['ids' => $ids]);
        $response->assertOk()->assertHeader('content-type', 'application/zip');
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $this->assertStringStartsWith('New Vacancy - 2026', $zip->getNameIndex(0));
        $zip->close();
    }

    public function test_legal_files_need_a_type_of_document(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->grantProjects($admin, ['TSE-100-000']);
        $file = fn () => [UploadedFile::fake()->create('agreement.pdf', 10, 'application/pdf')];

        $this->actingAs($admin)->post('/projects/TSE-100-000/legal/files', ['files' => $file()])
            ->assertSessionHasErrors('document_type');
        $this->actingAs($admin)->post('/projects/TSE-100-000/legal/files', ['document_type' => 'XYZ', 'files' => $file()])
            ->assertSessionHasErrors('document_type');

        $this->actingAs($admin)->post('/projects/TSE-100-000/legal/files', ['document_type' => 'MOU', 'files' => $file()])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('documents', ['project_code' => 'TSE-100-000', 'category' => 'legal', 'document_type' => 'MOU']);

        // The upload form offers the three types, and the list shows the type of each file.
        $this->actingAs($admin)->get('/projects/TSE-100-000/legal')->assertOk()
            ->assertSee('Type of Document')
            ->assertSee('MOA (Memorandum of Agreement)')
            ->assertSee('LOA (Letter of Agreement)')
            ->assertSee('MOU (Memorandum of Understanding)')
            ->assertSee('title="MOU (Memorandum of Understanding)"', false);

        // Other tabs do not ask for a type, and ignore one that is sent.
        $this->actingAs($admin)->post('/projects/TSE-100-000/protocol/files', ['document_type' => 'MOA', 'files' => $file()])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('documents', ['category' => 'protocol', 'document_type' => null]);
    }

    public function test_proposal_and_reports_files_need_a_title(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->grantProjects($admin, ['TSE-100-000']);
        $file = fn () => [UploadedFile::fake()->create('file.pdf', 10, 'application/pdf')];

        foreach (['proposal' => 'Research proposal 2026', 'reports' => 'Annual accomplishment report'] as $tab => $title) {
            $this->actingAs($admin)->post("/projects/TSE-100-000/{$tab}/files", ['files' => $file()])
                ->assertSessionHasErrors('title');

            $this->actingAs($admin)->get("/projects/TSE-100-000/{$tab}")->assertOk()
                ->assertSee('name="title"', false);

            $this->actingAs($admin)->post("/projects/TSE-100-000/{$tab}/files", ['title' => $title, 'files' => $file()])
                ->assertSessionHasNoErrors();
            $this->assertDatabaseHas('documents', ['project_code' => 'TSE-100-000', 'category' => $tab, 'title' => $title]);
        }

        // One file at a time, like a PPMP.
        $this->actingAs($admin)->post('/projects/TSE-100-000/reports/files', [
            'title' => 'Two files', 'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('files');

        // The Protocol tab has no title box.
        $this->actingAs($admin)->get('/projects/TSE-100-000/protocol')->assertOk()->assertDontSee('name="title"', false);
    }

    public function test_sidebar_shows_the_position_and_the_role_on_separate_lines(): void
    {
        Storage::fake('local');
        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'position' => 'Computer Programmer I']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER, 'first_name' => 'Zharen', 'last_name' => 'Borja', 'id_number' => '21-0126']);

        // Super Administrator: the position, and the role on the next line (no "Position | Role" any more).
        $this->actingAs($super)->get('/')->assertOk()
            ->assertSeeInOrder(['<small title="Computer Programmer I">Computer Programmer I</small>', '<small class="user-chip__role">Super Administrator</small>'], false)
            ->assertDontSee('Computer Programmer I | Super Administrator');

        // Administrator without a position: just the role line.
        $this->actingAs($admin)->get('/')->assertOk()
            ->assertSee('<small class="user-chip__role">Administrator</small>', false);

        // A User sees only the position, taken from the latest contract; nothing when there is none, and never a role line.
        $this->actingAs($member)->get('/')->assertOk()->assertDontSee('user-chip__role', false);
        $this->contractFor($member, ['category' => 'contract', 'position' => 'Research Assistant', 'period_from' => '2026-01-01', 'period_to' => '2026-12-31']);
        $this->actingAs($member)->get('/')->assertOk()
            ->assertSee('<small title="Research Assistant">Research Assistant</small>', false)
            ->assertDontSee('user-chip__role', false)
            ->assertDontSee('Research Assistant | User');
    }

    public function test_administrators_set_their_position_from_the_encoded_list_while_they_have_no_contract(): void
    {
        Storage::fake('local');
        \App\Models\ContractPosition::create(['name' => 'Computer Programmer I']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($member)->post('/profile/position', ['position' => 'Computer Programmer I'])->assertForbidden();

        $this->actingAs($admin)->post('/profile/position', ['position' => 'Not Listed'])->assertSessionHasErrors('position');
        $this->actingAs($admin)->post('/profile/position', ['position' => 'Computer Programmer I'])->assertSessionHasNoErrors();
        $this->assertSame('Computer Programmer I', $admin->fresh()->position);

        $this->actingAs($admin)->get('/profile')->assertOk()
            ->assertSee('name="position"', false)
            ->assertSee('Computer Programmer I');

        // Once a contract is uploaded for the account, its position is used and the box is gone.
        $this->contractFor($admin, ['category' => 'contract', 'position' => 'Senior Analyst', 'period_from' => '2026-01-01', 'period_to' => '2026-12-31']);
        $this->actingAs($admin)->post('/profile/position', ['position' => 'Computer Programmer I'])->assertForbidden();
        $this->actingAs($admin)->get('/profile')->assertOk()
            ->assertDontSee('name="position"', false)
            ->assertSee('Senior Analyst');
    }

    public function test_super_administrators_edit_the_position_of_accounts_without_a_contract(): void
    {
        Storage::fake('local');
        \App\Models\ContractPosition::create(['name' => 'Computer Programmer I']);
        \App\Models\ContractPosition::create(['name' => 'Statistician II']);
        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $target = User::factory()->create(['role' => User::ROLE_ADMIN, 'first_name' => 'Tess', 'last_name' => 'Target', 'email' => 'tess@sed.local']);
        $payload = fn (array $extra = []) => array_merge([
            'first_name' => 'Tess', 'last_name' => 'Target', 'email' => 'tess@sed.local', 'role' => User::ROLE_ADMIN,
        ], $extra);

        $this->actingAs($super)->put('/accounts/'.$target->id, $payload(['position' => 'Not Listed']))->assertSessionHasErrors('position');
        $this->actingAs($super)->put('/accounts/'.$target->id, $payload(['position' => 'Computer Programmer I']))->assertSessionHasNoErrors();
        $this->assertSame('Computer Programmer I', $target->fresh()->position);

        // With an uploaded contract the position of the account is not changed here.
        $this->contractFor($target, ['category' => 'contract', 'position' => 'Senior Analyst']);
        $this->actingAs($super)->put('/accounts/'.$target->id, $payload(['position' => 'Statistician II']))->assertSessionHasNoErrors();
        $this->assertSame('Computer Programmer I', $target->fresh()->position);
    }

    public function test_profile_photos_are_stored_as_clean_square_pictures(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('The GD extension is not installed.');
        }

        Storage::fake('local');
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($user)->post('/profile', ['avatar' => UploadedFile::fake()->image('me.jpg', 1200, 800)])->assertSessionHasNoErrors();
        $user->refresh();

        // The stored picture is a 512 px square, with 96 px and 256 px copies for small and large uses.
        $this->assertSame([512, 512], array_slice(getimagesizefromstring(Storage::disk('local')->get($user->avatar_path)), 0, 2));
        foreach ([96, 256] as $size) {
            $response = $this->actingAs($user)->get('/avatars/'.$user->id.'?s='.$size)->assertOk();
            $this->assertSame([$size, $size], array_slice(getimagesizefromstring($response->streamedContent()), 0, 2));
        }

        // A new photo replaces the old one and its copies.
        $old = $user->avatar_path;
        $this->actingAs($user)->post('/profile', ['avatar' => UploadedFile::fake()->image('new.jpg', 600, 600)])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($old);
    }

    public function test_passwords_need_eight_characters_with_mixed_case_numbers_and_symbols(): void
    {
        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $account = fn (string $password, string $email = 'new@sed.local') => [
            'first_name' => 'New', 'last_name' => 'Person', 'email' => $email, 'role' => User::ROLE_USER,
            'password' => $password, 'password_confirmation' => $password,
        ];

        foreach (['Ab1!', 'password123!', 'PASSWORD123!', 'Password!!!!', 'Password1234'] as $weak) {
            $this->actingAs($super)->post('/accounts', $account($weak))->assertSessionHasErrors('password');
        }
        $this->assertDatabaseMissing('users', ['email' => 'new@sed.local']);

        $this->actingAs($super)->post('/accounts', $account('Str0ng&Secret'))->assertSessionHasNoErrors();
        $created = User::where('email', 'new@sed.local')->firstOrFail();

        // The same rule applies when a password is changed; leaving it blank keeps the current one.
        $payload = fn (array $extra = []) => array_merge(['first_name' => 'New', 'last_name' => 'Person', 'email' => 'new@sed.local', 'role' => User::ROLE_USER], $extra);
        $this->actingAs($super)->put('/accounts/'.$created->id, $payload(['password' => 'weakpass', 'password_confirmation' => 'weakpass']))->assertSessionHasErrors('password');
        $this->actingAs($super)->put('/accounts/'.$created->id, $payload())->assertSessionHasNoErrors();

        $this->actingAs($super)->get('/accounts')->assertOk()->assertSee('special symbol');
    }

    public function test_profile_photos_can_be_cropped_before_saving(): void
    {
        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        // The crop window is on every page, and both photo boxes open it.
        $this->actingAs($super)->get('/profile')->assertOk()
            ->assertSee('id="crop-modal"', false)
            ->assertSee('data-crop-viewport', false)
            ->assertSee('data-avatar-input data-crop-avatar', false);
        $this->actingAs($super)->get('/accounts')->assertOk()
            ->assertSee('type="file" name="avatar"', false)
            ->assertSee('data-crop-avatar', false);
    }

    public function test_the_account_form_manages_the_profile_photo_with_crop(): void
    {
        Storage::fake('local');
        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $withPhoto = User::factory()->create(['role' => User::ROLE_USER]);
        $withoutPhoto = User::factory()->create(['role' => User::ROLE_USER]);
        $this->actingAs($super)->put('/accounts/'.$withPhoto->id, [
            'first_name' => 'Has', 'last_name' => 'Photo', 'email' => $withPhoto->email, 'role' => 'user',
            'avatar' => UploadedFile::fake()->image('a.jpg', 600, 600),
        ])->assertSessionHasNoErrors();

        $page = $this->actingAs($super)->get('/accounts')->assertOk();

        // The form has a photo box (preview, choose/change, remove) and the crop window opens above it.
        $page->assertSee('data-photo-field', false)->assertSee('data-photo-image', false)->assertSee('data-photo-initials', false)
            ->assertSee('data-photo-remove', false)->assertSee('data-photo-remove-input', false)
            ->assertSee('type="file" name="avatar"', false)->assertSee('data-crop-avatar', false)
            ->assertSee('class="modal modal--top" id="crop-modal"', false);
        $this->assertStringContainsString('.modal--top { z-index: 200; }', file_get_contents(public_path('css/sed.css')));

        // Each Edit button carries the current photo (or none) and the initials for the preview.
        $this->assertStringContainsString('&quot;avatar_url&quot;:&quot;', $page->getContent());
        $this->assertStringContainsString('avatars\\/'.$withPhoto->id.'?s=256', str_replace('&quot;', '"', $page->getContent()));
        $this->assertStringContainsString('&quot;avatar_url&quot;:null', $page->getContent());
        $this->assertNotNull($withoutPhoto->initials());
    }

    public function test_administrators_upload_replace_and_remove_account_photos_but_not_for_super_administrators(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'first_name' => 'Ada', 'last_name' => 'Admin']);
        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'first_name' => 'Sue', 'last_name' => 'Super']);
        $member = User::factory()->create(['role' => User::ROLE_USER, 'first_name' => 'Mia', 'last_name' => 'Member']);
        $form = fn (User $user, array $extra = []) => array_merge(['first_name' => $user->first_name, 'last_name' => $user->last_name, 'email' => $user->email, 'role' => $user->role], $extra);

        // Upload while editing: the picture is stored as a clean 512 px square.
        $this->actingAs($admin)->put('/accounts/'.$member->id, $form($member, ['avatar' => UploadedFile::fake()->image('big.jpg', 1200, 800)]))->assertSessionHasNoErrors();
        $first = $member->fresh()->avatar_path;
        $this->assertNotNull($first);
        $this->assertSame([512, 512], array_slice(getimagesizefromstring(Storage::disk('local')->get($first)), 0, 2));

        // Replace: the old picture is deleted.
        $this->actingAs($admin)->put('/accounts/'.$member->id, $form($member, ['avatar' => UploadedFile::fake()->image('new.png', 640, 640)]))->assertSessionHasNoErrors();
        $this->assertNotSame($first, $member->fresh()->avatar_path);
        Storage::disk('local')->assertMissing($first);

        // Saving without touching the photo keeps it; an empty remove box (the form sends one) does not remove it.
        $kept = $member->fresh()->avatar_path;
        $this->actingAs($admin)->put('/accounts/'.$member->id, $form($member, ['remove_avatar' => '']))->assertSessionHasNoErrors();
        $this->assertSame($kept, $member->fresh()->avatar_path);

        // Remove.
        $this->actingAs($admin)->put('/accounts/'.$member->id, $form($member, ['remove_avatar' => '1']))->assertSessionHasNoErrors();
        $this->assertNull($member->fresh()->avatar_path);
        Storage::disk('local')->assertMissing($kept);

        // A photo can be added when the account is created.
        $this->actingAs($admin)->post('/accounts', [
            'first_name' => 'Brand', 'last_name' => 'New', 'email' => 'brand.new@sed.local', 'role' => 'user',
            'password' => 'Str0ngPassw0rd!', 'password_confirmation' => 'Str0ngPassw0rd!',
            'avatar' => UploadedFile::fake()->image('p.jpg', 300, 300),
        ])->assertSessionHasNoErrors();
        $this->assertNotNull(User::where('email', 'brand.new@sed.local')->firstOrFail()->avatar_path);

        // Only pictures up to 2 MB are accepted.
        $this->actingAs($admin)->put('/accounts/'.$member->id, $form($member, ['avatar' => UploadedFile::fake()->image('huge.jpg', 600, 600)->size(3000)]))->assertSessionHasErrors('avatar');
        $this->actingAs($admin)->put('/accounts/'.$member->id, $form($member, ['avatar' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('avatar');

        // An Administrator cannot change a Super Administrator's photo; a Super Administrator can.
        $this->actingAs($admin)->put('/accounts/'.$super->id, $form($super, ['avatar' => UploadedFile::fake()->image('x.jpg', 300, 300)]))->assertForbidden();
        $this->assertNull($super->fresh()->avatar_path);
        $this->actingAs($super)->put('/accounts/'.$admin->id, $form($admin, ['avatar' => UploadedFile::fake()->image('x.jpg', 300, 300)]))->assertSessionHasNoErrors();
        $this->assertNotNull($admin->fresh()->avatar_path);

        // Plain Users cannot manage other accounts' photos.
        $this->actingAs($member)->put('/accounts/'.$admin->id, $form($admin, ['remove_avatar' => '1']))->assertForbidden();
    }

    public function test_about_page_describes_the_current_system(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)->get('/about')->assertOk()
            ->assertSee('Type of Document')
            ->assertSee('Rows per page')
            ->assertSee('Restore')
            ->assertSee('Last updated')
            ->assertSee('crop')
            ->assertSee('special symbol');
    }
}
