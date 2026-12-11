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

    public function test_users_can_upload_their_own_profile_photo(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)
            ->post('/profile', ['avatar' => UploadedFile::fake()->create('me.png', 50, 'image/png')])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->avatar_path);
        $this->actingAs($user)->get('/avatars/'.$user->id)->assertOk();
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

        \App\Models\InventoryPerson::create(['name' => 'Maria Santos', 'type' => 'co_accountable']);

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

    public function test_only_admins_manage_the_accountable_lists(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)->post('/inventory/people', ['name' => 'Juan Dela Cruz', 'type' => 'accountable'])->assertForbidden();

        $this->actingAs($admin)->post('/inventory/people', ['name' => 'Juan  Dela Cruz', 'type' => 'accountable'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/inventory/people', ['name' => 'Pedro Reyes', 'type' => 'co_accountable'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_people', ['name' => 'Juan Dela Cruz', 'type' => 'accountable']);
        $this->assertDatabaseHas('inventory_people', ['name' => 'Pedro Reyes', 'type' => 'co_accountable']);

        // A type is required, and duplicates are refused regardless of letter case or type.
        $this->actingAs($admin)->post('/inventory/people', ['name' => 'Someone New'])->assertSessionHasErrors('type');
        $this->actingAs($admin)->post('/inventory/people', ['name' => 'juan dela cruz', 'type' => 'co_accountable'])->assertSessionHasErrors('name');

        // Each name only fits its own dropdown: employees are Accountable, contractors are Co-Accountable.
        $this->actingAs($admin)->post('/inventory', [
            'item_name' => 'Monitor', 'category' => 'IT Equipment', 'quantity' => 1, 'item_condition' => 'Serviceable',
            'accountable' => 'Juan Dela Cruz', 'co_accountable' => 'Pedro Reyes',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/inventory', [
            'item_name' => 'Mouse', 'category' => 'IT Equipment', 'quantity' => 1, 'item_condition' => 'Serviceable',
            'accountable' => 'Pedro Reyes',
        ])->assertSessionHasErrors('accountable');

        $this->actingAs($admin)->post('/inventory', [
            'item_name' => 'Keyboard', 'category' => 'IT Equipment', 'quantity' => 1, 'item_condition' => 'Serviceable',
            'co_accountable' => 'Juan Dela Cruz',
        ])->assertSessionHasErrors('co_accountable');

        // Removing a name keeps existing records but it can no longer be picked for new ones.
        $person = \App\Models\InventoryPerson::where('name', 'Pedro Reyes')->firstOrFail();
        $this->actingAs($user)->delete('/inventory/people/'.$person->id)->assertForbidden();
        $this->actingAs($admin)->delete('/inventory/people/'.$person->id)->assertRedirect();

        $this->assertDatabaseHas('inventory_items', ['item_name' => 'Monitor', 'co_accountable' => 'Pedro Reyes']);
        $this->actingAs($admin)->post('/inventory', [
            'item_name' => 'Webcam', 'category' => 'IT Equipment', 'quantity' => 1, 'item_condition' => 'Serviceable',
            'co_accountable' => 'Pedro Reyes',
        ])->assertSessionHasErrors('co_accountable');
    }
}
