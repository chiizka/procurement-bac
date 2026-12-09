<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Models\PurchaseRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseRequestSignatoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_signatories_are_saved_updated_and_printed(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $data = [
            'action' => 'draft', 'title' => 'Test signatories', 'pr_date' => '2026-11-23',
            'entity_name' => 'DOLE RO5', 'office_section' => 'BAC', 'purpose' => 'Supplies',
            'end_user' => 'End User', 'requested_by' => 'Requester',
            'requested_by_position' => 'Officer', 'certified_funds_available' => 'Certifier',
            'certified_funds_available_position' => 'Accountant',
            'approved_by' => 'Approver', 'approved_by_position' => 'Director',
        ];
        $saved = $this->post(route('purchase-requests.store'), $data)->assertSessionHasNoErrors();
        $pr = PurchaseRequest::where('title', $data['title'])->firstOrFail();
        $saved->assertRedirect(route('purchase-requests.show', $pr).'#documents-heading');
        foreach (array_diff_key($data, ['action' => true]) as $field => $value) {
            $this->assertEquals($value, $field === 'pr_date' ? $pr->pr_date->format('Y-m-d') : $pr->$field);
        }
        $this->get('/purchase-requests/'.$pr->id.'/print')->assertOk()
            ->assertSee('Requester')->assertSee('Accountant')->assertSee('Director')
            ->assertDontSee('JOAN B. REBUTICA')->assertDontSee('ANGELICA JOY L. NAPOLIS');
        foreach (['requested_by', 'requested_by_position', 'certified_funds_available', 'certified_funds_available_position', 'approved_by', 'approved_by_position'] as $field) {
            $data[$field] = '';
        }
        $this->put(route('purchase-requests.update', $pr), $data)->assertSessionHasNoErrors()
            ->assertRedirect(route('purchase-requests.show', $pr).'#documents-heading');
        $pr->refresh();
        $this->assertNull($pr->requested_by);
        $this->assertNull($pr->certified_funds_available);
        $this->assertNull($pr->approved_by_position);
        $this->assertSame('End User', $pr->end_user);
        $this->get('/purchase-requests/'.$pr->id.'/print')->assertOk()->assertDontSee('Requester')->assertDontSee('Director');
    }

    public function test_signing_times_are_validated_preserved_and_audited(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $data = [
            'action' => 'draft', 'title' => 'Test signing times', 'pr_date' => '2026-11-23',
            'entity_name' => 'DOLE RO5', 'office_section' => 'BAC', 'purpose' => 'Supplies',
            'requested_by_signed_at' => '2026-11-23T08:05',
            'certified_funds_available_signed_at' => '2026-11-23T10:20',
            'approved_by_signed_at' => '2026-11-24T14:30',
        ];

        $this->post(route('purchase-requests.store'), $data)->assertSessionHasNoErrors();
        $pr = PurchaseRequest::where('title', $data['title'])->firstOrFail();
        $edit = $this->get(route('purchase-requests.edit', $pr))->assertOk();
        foreach (PurchaseRequest::SIGNATORY_ROLES as $role => $label) {
            $field = $role.'_signed_at';
            $this->assertSame($data[$field], $pr->$field->format('Y-m-d\TH:i'));
            $edit->assertSee('value="'.$data[$field].'"', false);
        }
        $this->get(route('purchase-requests.show', $pr))->assertOk()->assertSee('Nov 24, 2026 2:30 PM PHT');

        $this->put(route('purchase-requests.update', $pr), array_replace($data, ['approved_by_signed_at' => '2026-02-30T14:30']))
            ->assertSessionHasErrors('approved_by_signed_at');

        $this->put(route('purchase-requests.update', $pr), array_replace($data, [
            'requested_by_signed_at' => '2026-11-23T08:45',
            'approved_by_signed_at' => '',
        ]))->assertSessionHasNoErrors();
        $pr->refresh();
        $this->assertSame('08:45', $pr->requested_by_signed_at->format('H:i'));
        $this->assertNull($pr->approved_by_signed_at);
        $this->get(route('purchase-requests.logs', $pr))->assertOk()
            ->assertSee('Requested By Signed At')->assertSee('2026-11-23 08:45:00');
    }
}
