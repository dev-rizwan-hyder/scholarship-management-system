<?php

namespace Tests\Feature;

use App\Models\Panel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Interview Panel Time Validation Tests
 *
 * Verifies that:
 * 1. Panel start and end times are properly validated (H:i format)
 * 2. End time must be after start time
 * 3. Times are stored in H:i:s format in the database
 * 4. Creating, editing, and updating panels works correctly
 * 5. Form validation displays clear error messages
 */
class InterviewPanelTimeValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@panel.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
    }

    /**
     * Test: Valid panel creation with correct time format
     */
    public function test_create_panel_with_valid_times()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.panels.store'), [
            'panel_name' => 'Test Panel',
            'panel_date' => '2026-12-15',
            'panel_start' => '09:00',
            'panel_end' => '10:30',
        ]);

        $response->assertRedirect(route('admin.panels.index'));
        $this->assertDatabaseHas('panels', [
            'panel_name' => 'Test Panel',
            'panel_start' => '09:00:00',
            'panel_end' => '10:30:00',
        ]);
    }

    /**
     * Test: Panel creation rejects when end time equals start time
     */
    public function test_create_panel_rejects_equal_times()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.panels.store'), [
            'panel_name' => 'Test Panel',
            'panel_date' => '2026-12-15',
            'panel_start' => '09:00',
            'panel_end' => '09:00',
        ]);

        $response->assertSessionHasErrors(['panel_end']);
        $this->assertDatabaseMissing('panels', ['panel_name' => 'Test Panel']);
    }

    /**
     * Test: Panel creation rejects when end time is before start time
     */
    public function test_create_panel_rejects_end_before_start()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.panels.store'), [
            'panel_name' => 'Test Panel',
            'panel_date' => '2026-12-15',
            'panel_start' => '10:30',
            'panel_end' => '09:00',
        ]);

        $response->assertSessionHasErrors(['panel_end']);
        $this->assertDatabaseMissing('panels', ['panel_name' => 'Test Panel']);
    }

    /**
     * Test: Panel creation rejects invalid time format
     */
    public function test_create_panel_rejects_invalid_time_format()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.panels.store'), [
            'panel_name' => 'Test Panel',
            'panel_start' => 'invalid',
            'panel_end' => '10:30',
        ]);

        $response->assertSessionHasErrors(['panel_start']);
        $this->assertDatabaseMissing('panels', ['panel_name' => 'Test Panel']);
    }

    /**
     * Test: Panel creation requires start and end times
     */
    public function test_create_panel_requires_start_and_end_times()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.panels.store'), [
            'panel_name' => 'Test Panel',
        ]);

        $response->assertSessionHasErrors(['panel_start', 'panel_end']);
        $this->assertDatabaseMissing('panels', ['panel_name' => 'Test Panel']);
    }

    /**
     * Test: Panel creation requires panel name
     */
    public function test_create_panel_requires_panel_name()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.panels.store'), [
            'panel_start' => '09:00',
            'panel_end' => '10:30',
        ]);

        $response->assertSessionHasErrors(['panel_name']);
    }

    /**
     * Test: Panel date is optional
     */
    public function test_create_panel_with_optional_date()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.panels.store'), [
            'panel_name' => 'Test Panel',
            'panel_start' => '09:00',
            'panel_end' => '10:30',
        ]);

        $response->assertRedirect(route('admin.panels.index'));
        $this->assertDatabaseHas('panels', [
            'panel_name' => 'Test Panel',
            'panel_date' => null,
        ]);
    }

    /**
     * Test: Edit panel GET form shows existing values
     */
    public function test_edit_panel_shows_existing_values()
    {
        $panel = Panel::create([
            'panel_name' => 'Existing Panel',
            'panel_date' => '2026-12-15',
            'panel_start' => '09:00:00',
            'panel_end' => '10:30:00',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.panels.edit', $panel));

        $response->assertOk();
        $response->assertViewHas('panel', $panel);
        $response->assertSee('Existing Panel');
        $response->assertSee('09:00');
        $response->assertSee('10:30');
    }

    /**
     * Test: Update panel with new valid times
     */
    public function test_update_panel_with_new_times()
    {
        $panel = Panel::create([
            'panel_name' => 'Original Panel',
            'panel_start' => '09:00:00',
            'panel_end' => '10:30:00',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.panels.update', $panel), [
            'panel_name' => 'Updated Panel',
            'panel_start' => '14:00',
            'panel_end' => '15:00',
        ]);

        $response->assertRedirect(route('admin.panels.index'));
        $this->assertDatabaseHas('panels', [
            'id' => $panel->id,
            'panel_name' => 'Updated Panel',
            'panel_start' => '14:00:00',
            'panel_end' => '15:00:00',
        ]);
    }

    /**
     * Test: Update panel rejects invalid time range
     */
    public function test_update_panel_rejects_invalid_time_range()
    {
        $panel = Panel::create([
            'panel_name' => 'Original Panel',
            'panel_start' => '09:00:00',
            'panel_end' => '10:30:00',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.panels.update', $panel), [
            'panel_start' => '14:00',
            'panel_end' => '14:00',
        ]);

        $response->assertSessionHasErrors(['panel_end']);
        $this->assertDatabaseHas('panels', [
            'id' => $panel->id,
            'panel_start' => '09:00:00',
            'panel_end' => '10:30:00',
        ]);
    }

    /**
     * Test: Partial update (only start time) requires consistency
     */
    public function test_update_only_panel_start_time()
    {
        $panel = Panel::create([
            'panel_name' => 'Original Panel',
            'panel_start' => '09:00:00',
            'panel_end' => '10:30:00',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.panels.update', $panel), [
            'panel_start' => '08:00',
        ]);

        $response->assertRedirect(route('admin.panels.index'));
        $this->assertDatabaseHas('panels', [
            'id' => $panel->id,
            'panel_start' => '08:00:00',
            'panel_end' => '10:30:00',
        ]);
    }

    /**
     * Test: Non-admin cannot create panel
     */
    public function test_non_admin_cannot_create_panel()
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student@panel.test',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $response = $this->actingAs($student)->post(route('admin.panels.store'), [
            'panel_name' => 'Test Panel',
            'panel_start' => '09:00',
            'panel_end' => '10:30',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('panels', ['panel_name' => 'Test Panel']);
    }

    /**
     * Test: Panel with seconds in time input (edge case)
     */
    public function test_panel_handles_time_format_variations()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.panels.store'), [
            'panel_name' => 'Time Format Test',
            'panel_start' => '09:15',
            'panel_end' => '11:45',
        ]);

        $response->assertRedirect(route('admin.panels.index'));
        $panel = Panel::where('panel_name', 'Time Format Test')->first();
        $this->assertNotNull($panel);
        $this->assertStringContainsString('09:15', $panel->panel_start);
        $this->assertStringContainsString('11:45', $panel->panel_end);
    }

    /**
     * Test: Error messages are displayed for invalid times
     */
    public function test_validation_error_messages_displayed()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.panels.store'), [
            'panel_name' => 'Error Test Panel',
            'panel_start' => '10:00',
            'panel_end' => '10:00',
        ]);

        $response->assertSessionHasErrors(['panel_end' => 'End time must be after start time.']);
    }
}
