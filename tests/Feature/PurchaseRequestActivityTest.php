<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\DocumentEditLog;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseRequestActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_pr_changes_appear_once_and_item_only_edits_become_the_latest_update(): void
    {
        $editor = User::factory()->create(['name' => 'BAC Editor', 'role' => Role::Bac]);
        $this->actingAs($editor);
        $pr = $this->purchaseRequest($editor, 'PR-AUDIT');
        $item = $pr->items()->create(['line_type' => 'item', 'description' => 'Old item', 'sort_order' => 1]);
        $longDescription = str_repeat('Replacement item wording ', 6).'with final specification';
        $form = [
            'pr_no' => $pr->pr_no, 'pr_date' => '2026-12-01', 'entity_name' => 'DOLE',
            'office_section' => 'BAC', 'purpose' => 'Updated purpose', 'action' => 'created',
            'items' => [['id' => $item->id, 'line_type' => 'item', 'description' => 'Old item']],
        ];

        $this->put(route('purchase-requests.update', $pr), $form)->assertSessionHasNoErrors();
        $this->get(route('purchase-requests.logs', $pr))->assertOk()
            ->assertSee('Updated purpose')
            ->assertViewHas('logs', fn ($logs) => $logs->getCollection()->where('action', 'Updated')->count() === 1);

        $this->travelTo(now()->addMinute()->setSeconds(0));
        $form['items'][0]['description'] = $longDescription;
        $this->put(route('purchase-requests.update', $pr), $form)->assertSessionHasNoErrors();
        $this->assertSame(1, ActivityLog::query()->where('action', 'updated')->count());
        $expectedTime = now()->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT';

        $this->get(route('purchase-requests.index'))->assertOk()
            ->assertSee('PR date')->assertSee('Latest updates')->assertSee('PR PR-AUDIT updated')
            ->assertSee('BAC Editor')->assertSee($expectedTime);
        $this->get(route('purchase-requests.logs', $pr))->assertOk()
            ->assertSee('Items › 1 › Description')->assertSee('Old item')->assertSee($longDescription)
            ->assertSee($expectedTime)
            ->assertViewHas('logs', fn ($logs) => $logs->first()['changes']['items.0.description']['after'] === $longDescription);
    }

    public function test_group_and_each_lot_use_only_attributable_activity(): void
    {
        $editor = User::factory()->create(['name' => 'BAC Editor', 'role' => Role::Bac]);
        $this->actingAs($editor);
        $group = $this->purchaseRequest($editor, 'GROUP', ['is_group' => true]);
        $member = $this->purchaseRequest($editor, 'MEMBER', ['group_id' => $group->id]);
        $unrelated = $this->purchaseRequest($editor, 'UNRELATED');
        $rfqs = [];
        $lots = [];
        foreach (['FIRST', 'SECOND', 'EMPTY'] as $sort => $label) {
            $lots[$label] = $lot = $group->items()->create(['line_type' => 'lot_header', 'description' => $label, 'sort_order' => $sort + 1]);
            if ($label === 'EMPTY') {
                continue;
            }

            $rfqs[$label] = $rfq = $group->rfqs()->create([
                'rfq_no' => $label, 'rfq_date' => '2026-12-01', 'purpose' => 'Supplies',
                'status' => 'draft', 'created_by' => $editor->id,
            ]);
            $rfq->items()->create(['pr_item_id' => $lot->id, 'line_type' => 'lot_header', 'description' => $label, 'sort_order' => 1]);
        }
        $rfqs['FIRST']->delete();
        foreach ([[$rfqs['SECOND'], 1], [$rfqs['FIRST'], 2], [$member, 3], [$unrelated, 4]] as [$document, $minutes]) {
            DocumentEditLog::create([
                'document_type' => $document::class, 'document_id' => $document->id,
                'user_id' => null, 'editor_name' => 'Historical editor',
                'changes' => ['purpose' => ['before' => 'Supplies', 'after' => $document->logLabel().' history']],
                'created_at' => now()->addMinutes($minutes),
            ]);
        }

        $this->get(route('purchase-requests.index', ['q' => 'GROUP']))->assertOk()
            ->assertSee('No activity recorded')
            ->assertViewHas('latestUpdates', function ($updates) use ($group, $lots) {
                $latest = $updates[$group->id];

                return $latest['request'] === null
                    && $latest['lots'][$lots['SECOND']->id]['label'] === 'RFQ SECOND'
                    && $latest['lots'][$lots['FIRST']->id]['label'] === 'RFQ FIRST'
                    && $latest['lots'][$lots['EMPTY']->id] === null;
            });
        $this->get(route('purchase-requests.logs', ['purchaseRequest' => $group, 'document' => Rfq::class]))
            ->assertOk()->assertSee('RFQ SECOND history')->assertSee('RFQ FIRST history')
            ->assertSee('Historical editor')->assertDontSee('PR MEMBER history')->assertDontSee('PR UNRELATED history');
    }

    public function test_a_regular_pr_with_lots_only_shows_updates_on_its_lot_rows(): void
    {
        $editor = User::factory()->create(['role' => Role::Bac]);
        $this->actingAs($editor);
        $pr = $this->purchaseRequest($editor, 'REGULAR-LOT');
        $lot = $pr->items()->create(['line_type' => 'lot_header', 'description' => 'Local supplies', 'sort_order' => 1]);
        $rfq = $pr->rfqs()->create([
            'rfq_no' => 'RFQ-LOCAL', 'rfq_date' => '2026-12-01', 'purpose' => 'Supplies',
            'status' => 'draft', 'created_by' => $editor->id,
        ]);
        $rfq->items()->create(['pr_item_id' => $lot->id, 'line_type' => 'lot_header', 'description' => 'Local supplies', 'sort_order' => 1]);

        $this->get(route('purchase-requests.index', ['q' => $pr->pr_no]))->assertOk()
            ->assertSee('Local supplies')
            ->assertViewHas('latestUpdates', fn ($updates) =>
                $updates[$pr->id]['request'] === null
                && $updates[$pr->id]['lots'][$lot->id]['label'] === 'RFQ RFQ-LOCAL'
            );
    }

    public function test_procurement_can_read_pr_logs_and_return_to_filtered_list_page(): void
    {
        $procurement = User::factory()->create(['role' => Role::Procurement]);
        $pr = $this->purchaseRequest($procurement, 'RETURN');
        $this->get(route('purchase-requests.logs', $pr))->assertRedirect(route('login'));
        $this->actingAs($procurement);
        $context = ['q' => 'search term', 'page' => 2];
        for ($event = 0; $event < 32; $event++) {
            ActivityLog::create([
                'purchase_request_id' => $pr->id, 'subject_id' => $pr->id,
                'subject_type' => PurchaseRequest::class, 'subject_label' => $pr->logLabel(),
                'user_id' => $procurement->id, 'action' => 'updated', 'ip_address' => '127.10.1.2',
            ]);
        }

        $this->get(route('purchase-requests.logs', ['purchaseRequest' => $pr, ...$context, 'document' => PurchaseRequest::class, 'logs_page' => 2]))
            ->assertOk()->assertSee(route('purchase-requests.index', $context))
            ->assertSee('name="q" value="search term"', false)->assertSee('name="page" value="2"', false)
            ->assertViewHas('logs', fn ($logs) => $logs->currentPage() === 2 && $logs->count() === 3)
            ->assertDontSee('127.10.1.2');
        $this->get(route('purchase-requests.show', ['purchase_request' => $pr, ...$context]))->assertOk()
            ->assertSee('View logs')->assertDontSee('Edit history');
        $this->get(route('activity-logs.index'))->assertForbidden();
    }

    private function purchaseRequest(User $actor, string $number, array $attributes = []): PurchaseRequest
    {
        return PurchaseRequest::create($attributes + [
            'pr_no' => $number, 'pr_date' => '2026-12-01', 'entity_name' => 'DOLE',
            'office_section' => 'BAC', 'purpose' => 'Supplies',
            'status' => 'created', 'created_by' => $actor->id,
        ]);
    }
}
