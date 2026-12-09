<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\DocumentEditLog;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentEditsTest extends TestCase
{
    use RefreshDatabase;

    private function setupDocuments(): array
    {
        $user = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($user);
        $pr = PurchaseRequest::create([
            'pr_no' => 'PR-TEST', 'pr_date' => '2026-12-01', 'entity_name' => 'DOLE RO5',
            'office_section' => 'BAC', 'purpose' => 'Supplies', 'fund_cluster' => '999',
            'status' => 'created', 'created_by' => $user->id,
        ]);
        $rfq = $pr->rfqs()->create([
            'rfq_no' => 'RFQ-TEST', 'rfq_date' => '2026-12-01', 'purpose' => 'Supplies',
            'status' => 'created', 'created_by' => $user->id,
        ]);
        $item = $rfq->items()->create([
            'sort_order' => 1, 'line_type' => 'item', 'description' => "Screwdriver\nSteel shaft\nRubber grip",
            'quantity' => 2, 'unit' => 'pc', 'unit_cost' => 100, 'amount' => 200,
        ]);
        return [$pr, $rfq, $item];
    }

    public function test_fund_cluster_is_fixed_on_forms_and_storage(): void
    {
        [$pr, $rfq] = $this->setupDocuments();
        $this->assertSame('101', $pr->fund_cluster);
        $this->assertDatabaseHas('purchase_requests', ['id' => $pr->id, 'fund_cluster' => '101']);
        $this->get(route('purchase-requests.edit', $pr))->assertOk()->assertDontSee('Edit history');
        $rfq->delete();
        $this->get(route('purchase-requests.edit', $pr))->assertOk()->assertDontSee('name="fund_cluster"', false);
        $this->get(route('group-purchase-requests.create'))->assertOk()->assertDontSee('name="fund_cluster"', false);
        $this->get(route('purchase-requests.print', $pr))->assertOk()->assertSee('101');
    }

    public function test_created_rfq_edits_are_logged_even_when_twg_exists(): void
    {
        [$pr, $rfq] = $this->setupDocuments();
        $payload = [
            'action' => 'created', 'rfq_no' => $rfq->rfq_no, 'rfq_date' => '2026-12-01',
            'deadline_at' => '2026-12-10 12:00', 'purpose' => 'Updated supplies',
            'bac_chairperson_signed_at' => '2026-12-01T08:30',
            'items' => [['line_type' => 'item', 'description' => 'Updated item', 'quantity' => 2, 'unit_cost' => 100]],
        ];
        $this->put(route('rfqs.update', $rfq), $payload)->assertSessionHasNoErrors()
            ->assertRedirect(route('purchase-requests.show', $pr).'#rfq-'.$rfq->id)
            ->assertSessionHas('document_anchor', 'rfq-'.$rfq->id);
        $this->get(route('purchase-requests.show', $pr))->assertOk()->assertSee('RFQ updated.');
        $log = DocumentEditLog::sole();
        $this->assertSame(auth()->user()->name, $log->editor_name);
        $this->assertSame(['before' => 'Supplies', 'after' => 'Updated supplies'], $log->changes['purpose']);
        $this->assertArrayHasKey('items.0.description', $log->changes);
        $this->assertSame('2026-12-01 08:30:00', $log->changes['bac_chairperson_signed_at']['after']);
        $this->get(route('rfqs.show', $rfq))->assertOk()->assertSee('Edit history')->assertSee('Updated supplies')->assertSee('Dec 1, 2026 8:30 AM PHT');
        $this->get(route('rfqs.edit', $rfq))->assertOk()->assertDontSee('Edit history');
        $this->get(route('purchase-requests.logs', ['purchaseRequest' => $pr, 'document' => $rfq::class]))
            ->assertOk()->assertSee($log->editor_name)->assertSee('Updated supplies')->assertSee('Updated item');
        $this->put(route('rfqs.update', $rfq), $payload)->assertSessionHasNoErrors();
        $this->assertSame(1, DocumentEditLog::count());
        $rfq->twgReport()->create([
            'twg_no' => 'TWG-LOCK', 'twg_date' => '2026-12-01', 'project_name' => 'Supplies',
            'procurement_mode' => 'SVP', 'criteria' => 'SCRQ', 'status' => 'draft', 'created_by' => $pr->created_by,
        ]);
        $this->get(route('rfqs.edit', $rfq))->assertOk();
        $this->put(route('rfqs.update', $rfq), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, DocumentEditLog::count());
    }

    public function test_twg_brands_round_trip_and_price_cells_span_description_lines(): void
    {
        [$pr, $rfq, $item] = $this->setupDocuments();
        $payload = [
            'action' => 'created', 'twg_no' => 'TWG-TEST', 'twg_date' => '2026-12-01',
            'project_name' => 'Supplies', 'abc' => 200, 'procurement_mode' => 'SVP', 'criteria' => 'SCRQ',
            'suppliers' => [['name' => 'Supplier', 'quotes' => [$item->id => 75], 'brands' => [$item->id => 'Stanley']]],
            'signatories' => [['group' => 'evaluated', 'name' => 'Evaluator', 'signed_at' => '2026-12-01T08:45']],
        ];
        $this->post(route('rfqs.twg-reports.store', $rfq), $payload)->assertSessionHasNoErrors()
            ->assertRedirect(route('purchase-requests.show', $pr).'#rfq-'.$rfq->id);
        $twg = $rfq->twgReport()->firstOrFail();
        $this->assertDatabaseHas('twg_quotes', ['rfq_item_id' => $item->id, 'brand' => 'Stanley', 'unit_price' => 75]);
        $this->get(route('twg-reports.edit', $twg))->assertOk()->assertSee('Brand (optional)')->assertSee('Stanley')->assertDontSee('Edit history');
        $response = $this->get(route('twg-reports.print', $twg))->assertOk()->assertSee('Stanley')->assertSee('150.00');
        $html = new \DOMDocument();
        @$html->loadHTML($response->getContent());
        $xpath = new \DOMXPath($html);
        $this->assertSame(1, $xpath->query('//td[@rowspan="3" and contains(@class,"twg-amount")]/span[@class="twg-brand" and text()="Stanley"]')->length);
        $payload['suppliers'][0]['brands'][$item->id] = 'Bosch';
        $payload['signatories'][0]['signed_at'] = '2026-12-01T09:00';
        $this->put(route('twg-reports.update', $twg), $payload)->assertSessionHasNoErrors()
            ->assertRedirect(route('purchase-requests.show', $pr).'#rfq-'.$rfq->id);
        $log = DocumentEditLog::sole();
        $this->assertSame(['before' => 'Stanley', 'after' => 'Bosch'], $log->changes['suppliers.0.quotes.0.brand']);
        $this->assertSame(['before' => '2026-12-01T08:45', 'after' => '2026-12-01T09:00'], $log->changes['signatories.0.signed_at']);
        $this->get(route('twg-reports.show', $twg))->assertOk()->assertSee('Dec 1, 2026 9:00 AM PHT');
        $twg->abstractOfQuotation()->create([
            'abstract_no' => 'ABS-LOCK', 'abstract_date' => '2026-12-01', 'project_name' => 'Supplies',
            'procurement_mode' => 'SVP', 'abc' => 200, 'created_by' => $pr->created_by,
        ]);
        $this->get(route('twg-reports.edit', $twg))->assertOk();
        $this->put(route('twg-reports.update', $twg), $payload)->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_abstract_stays_editable_and_admin_can_edit_both_created_order_types(): void
    {
        [$pr, $rfq, $item] = $this->setupDocuments();
        $twg = $rfq->twgReport()->create([
            'twg_no' => 'TWG-ORDER', 'twg_date' => '2026-12-01', 'project_name' => 'Supplies',
            'procurement_mode' => 'SVP', 'criteria' => 'SCRQ', 'status' => 'created', 'created_by' => $pr->created_by,
        ]);
        $supplier = $twg->suppliers()->create(['sort_order' => 1, 'name' => 'Supplier']);
        $supplier->quotes()->create(['rfq_item_id' => $item->id, 'unit_price' => 75]);
        $abstract = $twg->abstractOfQuotation()->create([
            'abstract_no' => 'ABS-ORDER', 'abstract_date' => '2026-12-01', 'project_name' => 'Supplies',
            'procurement_mode' => 'SVP', 'abc' => 200, 'status' => 'created', 'recommendation' => 'award', 'created_by' => $pr->created_by,
        ]);
        $procurement = User::factory()->create(['role' => Role::Procurement]);
        foreach (['purchaseOrder' => 'purchase-orders', 'jobOrder' => 'job-orders'] as $relation => $route) {
            $prefix = $relation === 'purchaseOrder' ? 'po' : 'jo';
            $order = $abstract->$relation()->create([
                $prefix.'_no' => strtoupper($prefix).'-TEST', $prefix.'_date' => '2026-12-01',
                'twg_supplier_id' => $supplier->id, 'supplier_name' => 'Supplier', 'status' => 'created',
                'created_by' => $procurement->id,
            ] + ($prefix === 'po' ? ['procurement_mode' => 'SVP'] : []));
            $this->get(route('abstracts.edit', $abstract))->assertOk()->assertDontSee('Edit history');
            $this->put(route('abstracts.update', $abstract), [])->assertSessionHasErrors('abstract_date');
            $this->get(route('abstracts.show', $abstract))->assertOk()->assertSee(route('abstracts.edit', $abstract), false);
            $payload = [
                'action' => 'created', $prefix.'_date' => '2026-12-01', 'twg_supplier_id' => $supplier->id,
                'supplier_name' => 'Updated supplier name', 'supplier_address' => 'Legazpi',
                'place_of_delivery' => \App\Support\PoOptions::places()[0],
                'approver_signed_at' => '2026-12-01T10:00', 'accountant_signed_at' => '2026-12-01T10:15',
                'supplier_signed_at' => '2026-12-01T10:30',
            ] + ($prefix === 'po' ? [
                'procurement_mode' => 'SVP', 'delivery_term' => \App\Support\PoOptions::deliveryTerms()[0],
                'date_of_delivery' => '7 days', 'payment_term' => \App\Support\PoOptions::paymentTerms()[0],
            ] : ['delivery_period' => '7 days']);
            $this->get(route($route.'.edit', $order))->assertOk()->assertDontSee('Edit history');
            $this->put(route($route.'.update', $order), $payload)->assertSessionHasNoErrors()
                ->assertRedirect(route('purchase-requests.show', $pr).'#rfq-'.$rfq->id);
            $log = DocumentEditLog::latest('id')->firstOrFail();
            $this->assertSame(auth()->user()->name, $log->editor_name);
            $this->assertSame(['before' => 'Supplier', 'after' => 'Updated supplier name'], $log->changes['supplier_name']);
            $this->assertSame('2026-12-01 10:30:00', $log->changes['supplier_signed_at']['after']);
            $this->get(route($route.'.show', $order))->assertOk()->assertSee('Edit history')->assertSee(auth()->user()->name)
                ->assertSee('Dec 1, 2026 10:00 AM PHT')->assertSee('Dec 1, 2026 10:15 AM PHT')->assertSee('Dec 1, 2026 10:30 AM PHT');
            $this->actingAs(User::factory()->create(['role' => Role::Bac]));
            $this->get(route($route.'.edit', $order))->assertForbidden();
            $this->put(route($route.'.update', $order), $payload)->assertForbidden();
            $order->items()->delete();
            $order->delete();
            $this->actingAs(User::findOrFail($pr->created_by));
        }
    }

    public function test_upstream_edits_keep_item_supplier_quote_and_award_references(): void
    {
        [$pr, $rfq, $item] = $this->setupDocuments();
        $prItem = $pr->items()->create(['sort_order' => 1, 'line_type' => 'item', 'description' => 'Original PR item', 'quantity' => 2, 'unit_cost' => 100, 'amount' => 200]);
        $item->update(['pr_item_id' => $prItem->id]);
        $twg = $rfq->twgReport()->create([
            'twg_no' => 'TWG-LINKS', 'twg_date' => '2026-12-01', 'project_name' => 'Supplies',
            'procurement_mode' => 'SVP', 'criteria' => 'SCRQ', 'status' => 'created', 'created_by' => $pr->created_by,
        ]);
        $supplier = $twg->suppliers()->create(['sort_order' => 1, 'name' => 'Winner']);
        $second = $twg->suppliers()->create(['sort_order' => 2, 'name' => 'Second']);
        $quote = $supplier->quotes()->create(['rfq_item_id' => $item->id, 'unit_price' => 75, 'brand' => 'Original']);
        $abstract = $twg->abstractOfQuotation()->create([
            'abstract_no' => 'ABS-LINKS', 'abstract_date' => '2026-12-01', 'project_name' => 'Supplies',
            'procurement_mode' => 'SVP', 'abc' => 200, 'status' => 'created', 'recommendation' => 'award',
            'evaluations' => [$supplier->id => ['rank' => 1]], 'created_by' => $pr->created_by,
        ]);
        $po = $abstract->purchaseOrder()->create([
            'po_no' => 'PO-LINKS', 'po_date' => '2026-12-01', 'twg_supplier_id' => $supplier->id,
            'supplier_name' => 'Winner', 'procurement_mode' => 'SVP', 'status' => 'created', 'created_by' => $pr->created_by,
        ]);
        $this->put(route('purchase-requests.update', $pr), [
            'action' => 'created', 'pr_no' => $pr->pr_no, 'pr_date' => '2026-12-01', 'entity_name' => 'DOLE RO5',
            'office_section' => 'BAC', 'purpose' => 'Changed PR purpose',
            'items' => [['id' => $prItem->id, 'line_type' => 'item', 'description' => 'Changed PR item', 'quantity' => 2, 'unit_cost' => 100]],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($prItem->id, $item->fresh()->pr_item_id);
        $rfqPayload = [
            'action' => 'created', 'rfq_no' => $rfq->rfq_no, 'rfq_date' => '2026-12-01',
            'deadline_at' => '2026-12-10 12:00', 'purpose' => 'Changed RFQ purpose',
            'items' => [['id' => $item->id, 'pr_item_id' => $prItem->id, 'line_type' => 'item', 'description' => 'Changed RFQ item', 'quantity' => 3, 'unit_cost' => 100]],
        ];
        $this->put(route('rfqs.update', $rfq), $rfqPayload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($item->id, $quote->fresh()->rfq_item_id);
        $twgPayload = [
            'action' => 'created', 'twg_no' => $twg->twg_no, 'twg_date' => '2026-12-01',
            'project_name' => 'Changed TWG project', 'abc' => 300, 'procurement_mode' => 'SVP', 'criteria' => 'SCRQ',
            'suppliers' => [
                ['id' => $second->id, 'name' => 'Second'],
                ['id' => $supplier->id, 'name' => 'Updated winner', 'quotes' => [$item->id => 80], 'brands' => [$item->id => 'Updated brand']],
            ],
        ];
        $this->put(route('twg-reports.update', $twg), $twgPayload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($supplier->id, $po->fresh()->twg_supplier_id);
        $this->assertSame(1, $abstract->fresh()->evaluations[$supplier->id]['rank']);
        $this->assertSame('Updated brand', $quote->fresh()->brand);
        $this->assertSame('80.00', $quote->fresh()->unit_price);
        $this->assertSame(3, DocumentEditLog::count());
        $twgPayload['suppliers'] = [['id' => $second->id, 'name' => 'Second']];
        $this->put(route('twg-reports.update', $twg), $twgPayload)->assertSessionHasErrors('suppliers');
        $this->assertDatabaseHas('twg_suppliers', ['id' => $supplier->id]);
        $rfqPayload['items'] = [['id' => '', 'line_type' => 'item', 'description' => 'Replacement', 'quantity' => 1, 'unit_cost' => 1]];
        $this->put(route('rfqs.update', $rfq), $rfqPayload)->assertSessionHasErrors('items');
        $this->assertSame('Changed RFQ item', $item->fresh()->description);
        $this->assertSame(3, DocumentEditLog::count());
    }
}
