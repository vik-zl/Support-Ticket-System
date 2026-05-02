<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Priority;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_deadline_is_based_on_priority_sla(): void
    {
        $this->travelTo(now()->startOfMinute());

        $category = Category::query()->create([
            'name' => 'Billing',
            'is_active' => true,
        ]);

        $priority = Priority::query()->create([
            'name' => 'Critical',
            'sla_hours' => 8,
            'badge_color' => 'red',
            'sort_order' => 1,
        ]);

        $response = $this->post(route('tickets.store'), [
            'submitter_name' => 'Jamie Stone',
            'submitter_email' => 'jamie.stone@example.com',
            'subject' => 'Payment failed twice',
            'description' => 'The checkout page rejects a valid card after the final confirmation step.',
            'category_id' => $category->id,
            'priority_id' => $priority->id,
        ]);

        $ticket = Ticket::query()->firstOrFail();

        $response->assertRedirect(route('tickets.show', $ticket));
        $this->assertTrue($ticket->due_at->equalTo(now()->addHours(8)));
    }

    public function test_ticket_cannot_be_closed_without_resolution_note(): void
    {
        [$ticket, $staffMember] = $this->makeResolvedTicket();

        $response = $this->post(route('tickets.transition', $ticket), [
            'next_status' => Ticket::STATUS_CLOSED,
            'staff_member_id' => $staffMember->id,
        ]);

        $response->assertSessionHasErrors('resolution_note');
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_RESOLVED,
        ]);
    }

    public function test_closed_ticket_can_only_be_reopened_within_seventy_two_hours(): void
    {
        [$ticket, $staffMember] = $this->makeClosedTicket();

        $ticket->update([
            'closed_at' => now()->subHours(80),
        ]);

        $response = $this->post(route('tickets.transition', $ticket), [
            'next_status' => Ticket::STATUS_OPEN,
            'staff_member_id' => $staffMember->id,
            'transition_note' => 'User reports the same issue returned.',
        ]);

        $response->assertSessionHasErrors('next_status');
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_CLOSED,
        ]);
    }

    public function test_closed_ticket_can_be_reopened_once_under_allowed_conditions(): void
    {
        [$ticket, $staffMember, $priority] = $this->makeClosedTicket();

        $response = $this->post(route('tickets.transition', $ticket), [
            'next_status' => Ticket::STATUS_OPEN,
            'staff_member_id' => $staffMember->id,
            'transition_note' => 'Customer confirmed the issue returned after a new deployment.',
        ]);

        $response->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();

        $this->assertSame(Ticket::STATUS_OPEN, $ticket->status);
        $this->assertSame(1, $ticket->reopen_count);
        $this->assertTrue($ticket->due_at->equalTo($ticket->last_status_changed_at->copy()->addHours($priority->sla_hours)));
    }

    private function makeResolvedTicket(): array
    {
        $category = Category::query()->create([
            'name' => 'Bug Report',
            'is_active' => true,
        ]);

        $priority = Priority::query()->create([
            'name' => 'High',
            'sla_hours' => 24,
            'badge_color' => 'amber',
            'sort_order' => 1,
        ]);

        $staffMember = StaffMember::query()->create([
            'name' => 'Jordan Patel',
            'email' => 'jordan@example.com',
            'department' => 'Tier 2',
            'is_active' => true,
        ]);

        $ticket = Ticket::query()->create([
            'reference' => 'TKT-TEST-1',
            'submitter_name' => 'Alex Green',
            'submitter_email' => 'alex@example.com',
            'subject' => 'Export bug',
            'description' => 'Exporting a CSV fails after the final step.',
            'category_id' => $category->id,
            'priority_id' => $priority->id,
            'assigned_staff_member_id' => $staffMember->id,
            'status' => Ticket::STATUS_RESOLVED,
            'due_at' => now()->addHours(24),
            'started_at' => now()->subHours(3),
            'resolved_at' => now()->subHour(),
            'last_status_changed_at' => now()->subHour(),
        ]);

        return [$ticket, $staffMember, $priority];
    }

    private function makeClosedTicket(): array
    {
        [$ticket, $staffMember, $priority] = $this->makeResolvedTicket();

        $ticket->resolutionNotes()->create([
            'staff_member_id' => $staffMember->id,
            'author_name' => $staffMember->name,
            'note' => 'Patched the export payload serializer and verified the report output.',
        ]);

        $ticket->update([
            'status' => Ticket::STATUS_CLOSED,
            'closed_at' => now()->subHours(2),
            'last_status_changed_at' => now()->subHours(2),
        ]);

        return [$ticket, $staffMember, $priority];
    }
}
