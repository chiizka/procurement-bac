<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseRequestOverviewTest extends TestCase
{
    use RefreshDatabase;

    private function pr(array $attributes = []): PurchaseRequest
    {
        return PurchaseRequest::create(array_merge([
            'pr_no' => 'PR-'.uniqid(), 'pr_date' => '2026-11-24',
            'entity_name' => 'DOLE RO5', 'office_section' => 'BAC',
            'purpose' => 'Office supplies', 'status' => 'created',
            'created_by' => User::factory()->create()->id,
        ], $attributes));
    }

    private function rfq(PurchaseRequest $pr, string $number, string $status = 'created')
    {
        return $pr->rfqs()->create([
            'rfq_no' => $number, 'rfq_date' => '2026-11-24',
            'purpose' => 'Supplies', 'status' => $status, 'created_by' => $pr->created_by,
        ]);
    }

    private function twg($rfq, string $status = 'draft')
    {
        return $rfq->twgReport()->create([
            'twg_no' => 'TWG-'.$rfq->rfq_no, 'twg_date' => '2026-11-24',
            'project_name' => 'Supplies', 'abc' => 100, 'procurement_mode' => 'SVP',
            'criteria' => 'SCRQ', 'status' => $status, 'created_by' => $rfq->created_by,
        ]);
    }

    public function test_dashboard_counts_group_lots_once_and_filters_to_the_next_stage(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Bac]));
        $group = $this->pr(['is_group' => true, 'total_amount' => 1000]);
        $this->pr(['group_id' => $group->id, 'total_amount' => 1000]);
        $this->pr(['status' => 'draft', 'total_amount' => 250]);
        $lot = $group->items()->create(['sort_order' => 1, 'line_type' => 'lot_header', 'description' => 'Shared lot']);
        foreach (['FIRST', 'SECOND'] as $number) {
            $this->rfq($group, $number)->items()->create([
                'pr_item_id' => $lot->id, 'sort_order' => 1, 'line_type' => 'lot_header', 'description' => 'Shared lot',
            ]);
        }
        $unstarted = $group->items()->create(['sort_order' => 2, 'line_type' => 'lot_header', 'description' => 'Unstarted lot']);

        $this->get(route('dashboard', ['stage' => 'TWG']))->assertOk()
            ->assertViewHas('totalPrs', 2)
            ->assertViewHas('queueSize', 2)
            ->assertViewHas('worklistSize', 1)
            ->assertSee('₱1,250.00')->assertSee('Shared lot')->assertSee('Create TWG')->assertDontSee('Unstarted lot');
        $this->get(route('dashboard', ['stage' => 'RFQ']))->assertOk()
            ->assertViewHas('worklistSize', 1)->assertSee('Unstarted lot')
            ->assertSee('#lot-'.$unstarted->id)->assertDontSee('Shared lot');
        $this->get(route('purchase-requests.rfqs.create', ['purchase_request' => $group, 'lot' => $unstarted->id]))
            ->assertOk()->assertSee('href="'.route('purchase-requests.show', $group).'#lot-'.$unstarted->id.'"', false);
    }

    public function test_dashboard_summarizes_the_selected_singapore_month_and_keeps_the_full_worklist(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-03 08:00:00', 'Asia/Singapore'));
        $this->actingAs(User::factory()->create(['role' => Role::Bac]));

        $november = $this->pr(['pr_no' => 'NOVEMBER-PR', 'total_amount' => 125]);
        $november->forceFill(['created_at' => '2026-11-30 15:59:59'])->save();
        $this->rfq($november, 'DECEMBER-RFQ')->forceFill(['created_at' => '2026-11-30 16:00:00'])->save();
        $old = $this->pr(['pr_no' => 'OLDER-PR', 'total_amount' => 50]);
        $old->forceFill(['created_at' => '2026-11-15 00:00:00'])->save();
        $december = $this->pr(['pr_no' => 'DECEMBER-PR', 'total_amount' => 625]);
        $december->forceFill(['created_at' => '2026-11-30 16:00:00'])->save();

        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('totalPrs', 1)
            ->assertViewHas('queueSize', 2)
            ->assertViewHas('worklistSize', 3)
            ->assertSee('December 2026 summary')->assertSee('₱625.00')
            ->assertSee('Previous document added Dec 1, 2026')->assertSee('OLDER-PR');

        $this->get(route('dashboard', ['month' => '2026-11', 'stage' => 'TWG']))->assertOk()
            ->assertViewHas('totalPrs', 2)
            ->assertViewHas('queueSize', 1)
            ->assertViewHas('worklistSize', 1)
            ->assertSee('November 2026 summary')->assertSee('₱175.00')
            ->assertSee(route('dashboard', ['month' => '2026-11']).'#worklist', false);

        $this->get(route('dashboard', ['month' => '2026-01']))->assertOk()
            ->assertViewHas('totalPrs', 0)->assertViewHas('queueSize', 0)
            ->assertSee('₱0.00')->assertSee('OLDER-PR');

        $this->get(route('dashboard', ['month' => 'all', 'stage' => 'TWG']))->assertOk()
            ->assertViewHas('totalPrs', 3)
            ->assertViewHas('queueSize', 3)
            ->assertViewHas('worklistSize', 1)
            ->assertSee('All-time summary')->assertSee('₱800.00')
            ->assertSee(route('dashboard', ['month' => 'all']).'#worklist', false);

        foreach (['2026-13', '2027-01', ['2026-11']] as $invalidMonth) {
            $this->get(route('dashboard', ['month' => $invalidMonth]))->assertOk()
                ->assertSee('December 2026 summary');
        }
    }

    public function test_overview_links_directly_to_documents_and_keeps_rfq_editable(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $pr = $this->pr();
        $rfq = $this->rfq($pr, 'RFQ-1');
        $twg = $this->twg($rfq);
        $this->get(route('purchase-requests.show', $pr))->assertOk()
            ->assertSee('Key details')->assertSee('Documents')->assertSee('PR details and items')
            ->assertDontSee('Coming soon')->assertSee('Continue draft')->assertDontSee('Locked by TWG report')
            ->assertSee(route('rfqs.print', $rfq), false)
            ->assertSee(route('twg-reports.print', $twg), false)
            ->assertSee(route('twg-reports.edit', $twg), false)
            ->assertSee(route('rfqs.edit', $rfq), false);
        $this->get(route('rfqs.edit', $rfq))->assertOk();
    }

    public function test_drafts_and_group_members_do_not_offer_ineligible_creation(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Bac]));
        $draft = $this->pr(['status' => 'draft']);
        $this->get(route('purchase-requests.show', $draft))->assertOk()
            ->assertSee('Continue draft')->assertDontSee(route('purchase-requests.rfqs.create', $draft), false);
        $group = $this->pr(['is_group' => true]);
        $member = $this->pr(['group_id' => $group->id]);
        $this->get(route('purchase-requests.show', $member))->assertOk()
            ->assertSee('Open the group overview')->assertDontSee(route('purchase-requests.edit', $member), false)
            ->assertDontSee(route('purchase-requests.rfqs.create', $member), false);
        $rfq = $this->rfq($group, 'GROUP-DRAFT', 'draft');
        $this->get(route('purchase-requests.show', $group))->assertOk()
            ->assertDontSee('Locked by RFQs')->assertSee(route('purchase-requests.edit', $group), false)
            ->assertDontSee(route('rfqs.twg-reports.create', $rfq), false);
    }

    public function test_group_shows_each_rfq_and_unstarted_lot_and_counts_only_created_reports(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $pr = $this->pr(['is_group' => true]);
        $pr->items()->create(['sort_order' => 1, 'line_type' => 'lot_header', 'description' => 'Unstarted lot']);
        $first = $this->rfq($pr, 'LOT-A');
        $second = $this->rfq($pr, 'LOT-B');
        $this->twg($first, 'created');
        $this->twg($second);
        $deleted = $this->rfq($pr, 'DELETED');
        $this->twg($deleted, 'created');
        $deleted->delete();
        $this->get(route('purchase-requests.index'))->assertOk()->assertDontSee('TWG 1/2');
        $this->get(route('purchase-requests.show', $pr))->assertOk()
            ->assertSee('LOT-A')->assertSee('LOT-B')->assertSee('Unstarted lot')->assertSee('Create RFQ')
            ->assertDontSee('DELETED');
    }

    public function test_procurement_has_previews_without_write_actions(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Procurement]));
        $pr = $this->pr();
        $rfq = $this->rfq($pr, 'READ-ONLY');
        $twg = $this->twg($rfq);
        $this->get(route('purchase-requests.show', $pr))->assertOk()->assertSee('Read-only')
            ->assertSee(route('twg-reports.print', $twg), false)
            ->assertDontSee(route('twg-reports.edit', $twg), false)
            ->assertDontSee(route('purchase-requests.edit', $pr), false)
            ->assertDontSee(route('purchase-requests.rfqs.create', $pr), false);
    }

    public function test_index_shows_status_checks_per_lot_for_both_order_types_and_drafts(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $pr = $this->pr(['is_group' => true]);
        foreach (['PO', 'JO', 'DRAFT-PO', 'DRAFT-JO', 'DRAFT-ABSTRACT', 'DELETED'] as $number) {
            $lot = $pr->items()->create(['sort_order' => $pr->items()->count() + 1, 'line_type' => 'lot_header', 'description' => 'Lot '.$number]);
            $rfq = $this->rfq($pr, $number);
            $rfq->items()->create(['sort_order' => 1, 'line_type' => 'lot_header', 'pr_item_id' => $lot->id, 'description' => $lot->description]);
            $twg = $this->twg($rfq, 'created');
            $abstract = $twg->abstractOfQuotation()->create([
                'abstract_no' => 'ABS-'.$number, 'abstract_date' => '2026-11-24',
                'project_name' => 'Supplies', 'procurement_mode' => 'SVP', 'abc' => 100,
                'status' => $number === 'DRAFT-ABSTRACT' ? 'draft' : 'created',
                'created_by' => $pr->created_by,
            ]);
            if ($number === 'DRAFT-ABSTRACT') {
                continue;
            }
            $supplier = $twg->suppliers()->create(['sort_order' => 1, 'name' => 'Supplier']);
            $attributes = [
                'twg_supplier_id' => $supplier->id, 'supplier_name' => 'Supplier',
                'status' => str_starts_with($number, 'DRAFT-') ? 'draft' : 'created',
                'created_by' => $pr->created_by,
            ];
            if (str_ends_with($number, 'JO')) {
                $abstract->jobOrder()->create($attributes + ['jo_no' => $number, 'jo_date' => '2026-11-24']);
            } else {
                $abstract->purchaseOrder()->create($attributes + [
                    'po_no' => $number, 'po_date' => '2026-11-24', 'procurement_mode' => 'SVP',
                ]);
            }
            if ($number === 'DELETED') {
                $rfq->delete();
            }
        }
        $response = $this->get(route('purchase-requests.index'))->assertOk()
            ->assertDontSee('Abstract 4/5')->assertDontSee('PO/JO 2/5');
        $html = new \DOMDocument();
        @$html->loadHTML($response->getContent());
        $xpath = new \DOMXPath($html);
        foreach (['PO', 'JO', 'DRAFT-PO', 'DRAFT-JO', 'DRAFT-ABSTRACT', 'DELETED'] as $number) {
            $row = $xpath->query('//tr[td[normalize-space(.)="Lot '.$number.'"]]')->item(0);
            $this->assertNotNull($row);
            $expected = in_array($number, ['PO', 'JO']) ? 'Created' : ($number === 'DELETED' || $number === 'DRAFT-ABSTRACT' ? 'Not started' : 'In progress');
            $this->assertSame(1, $xpath->query('.//span[@aria-label="PO/JO: '.$expected.'"]', $row)->length);
        }
        $this->pr();
        $this->get(route('purchase-requests.index'))->assertOk()
            ->assertSee('aria-label="Abstract: Not started"', false)->assertSee('aria-label="PO/JO: Not started"', false);
    }

    public function test_created_rfq_without_report_offers_twg_creation(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Bac]));
        $pr = $this->pr();
        $rfq = $this->rfq($pr, 'READY');
        $this->get(route('purchase-requests.show', $pr))->assertOk()
            ->assertSee(route('rfqs.twg-reports.create', $rfq), false)
            ->assertSee(route('rfqs.edit', $rfq), false)->assertSee('Not started');
    }
}
