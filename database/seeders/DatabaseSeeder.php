<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Priority;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Login Issue', 'description' => 'Authentication or account access problems.'],
            ['name' => 'Billing', 'description' => 'Refunds, charges, or invoice questions.'],
            ['name' => 'Bug Report', 'description' => 'Unexpected application behavior or crashes.'],
            ['name' => 'Feature Request', 'description' => 'Suggestions for product improvements.'],
        ])->mapWithKeys(function (array $attributes) {
            $category = Category::query()->updateOrCreate(
                ['name' => $attributes['name']],
                [...$attributes, 'is_active' => true],
            );

            return [$category->name => $category];
        });

        $priorities = collect([
            ['name' => 'Low', 'sla_hours' => 72, 'badge_color' => 'slate', 'sort_order' => 1],
            ['name' => 'Medium', 'sla_hours' => 48, 'badge_color' => 'blue', 'sort_order' => 2],
            ['name' => 'High', 'sla_hours' => 24, 'badge_color' => 'amber', 'sort_order' => 3],
            ['name' => 'Critical', 'sla_hours' => 8, 'badge_color' => 'red', 'sort_order' => 4],
        ])->mapWithKeys(function (array $attributes) {
            $priority = Priority::query()->updateOrCreate(
                ['name' => $attributes['name']],
                $attributes,
            );

            return [$priority->name => $priority];
        });

        $staff = collect([
            ['name' => 'Avery Chen', 'email' => 'avery.chen@example.com', 'department' => 'Tier 1 Support'],
            ['name' => 'Jordan Patel', 'email' => 'jordan.patel@example.com', 'department' => 'Tier 2 Support'],
            ['name' => 'Maya Thompson', 'email' => 'maya.thompson@example.com', 'department' => 'Billing Ops'],
        ])->mapWithKeys(function (array $attributes) {
            $staffMember = StaffMember::query()->updateOrCreate(
                ['email' => $attributes['email']],
                [...$attributes, 'is_active' => true],
            );

            return [$staffMember->email => $staffMember];
        });

        if (Ticket::query()->exists()) {
            return;
        }

        $openTicket = Ticket::query()->create([
            'reference' => 'TKT-' . now()->format('ymd') . '-DEMO',
            'submitter_name' => 'Taylor Morgan',
            'submitter_email' => 'taylor.morgan@example.com',
            'subject' => 'Cannot reset my password',
            'description' => 'The password reset email never arrives, even after several attempts.',
            'category_id' => $categories['Login Issue']->id,
            'priority_id' => $priorities['High']->id,
            'status' => Ticket::STATUS_OPEN,
            'due_at' => now()->addHours($priorities['High']->sla_hours),
            'last_status_changed_at' => now(),
        ]);

        $openTicket->addStatusHistory(
            fromStatus: null,
            toStatus: Ticket::STATUS_OPEN,
            actorName: $openTicket->submitter_name,
            actorEmail: $openTicket->submitter_email,
            note: 'Demo seed ticket created.',
        );

        $activeTicket = Ticket::query()->create([
            'reference' => 'TKT-' . now()->format('ymd') . '-LIVE',
            'submitter_name' => 'Riley Brooks',
            'submitter_email' => 'riley.brooks@example.com',
            'subject' => 'Invoice total looks incorrect',
            'description' => 'My latest invoice shows a duplicate charge for the same service period.',
            'category_id' => $categories['Billing']->id,
            'priority_id' => $priorities['Critical']->id,
            'assigned_staff_member_id' => $staff['maya.thompson@example.com']->id,
            'status' => Ticket::STATUS_IN_PROGRESS,
            'due_at' => now()->subHour(),
            'started_at' => now()->subHours(2),
            'last_status_changed_at' => now()->subHours(2),
        ]);

        $activeTicket->addStatusHistory(
            fromStatus: null,
            toStatus: Ticket::STATUS_OPEN,
            actorName: $activeTicket->submitter_name,
            actorEmail: $activeTicket->submitter_email,
            note: 'Ticket submitted by requester.',
        );

        $activeTicket->addStatusHistory(
            fromStatus: Ticket::STATUS_OPEN,
            toStatus: Ticket::STATUS_IN_PROGRESS,
            actorName: $staff['maya.thompson@example.com']->name,
            staffMemberId: $staff['maya.thompson@example.com']->id,
            actorEmail: $staff['maya.thompson@example.com']->email,
            note: 'Investigating duplicated billing line items.',
        );

        $closedTicket = Ticket::query()->create([
            'reference' => 'TKT-' . now()->format('ymd') . '-DONE',
            'submitter_name' => 'Casey Flores',
            'submitter_email' => 'casey.flores@example.com',
            'subject' => 'App crashes when exporting report',
            'description' => 'Every export attempt closes the browser tab after reaching 100 percent.',
            'category_id' => $categories['Bug Report']->id,
            'priority_id' => $priorities['Medium']->id,
            'assigned_staff_member_id' => $staff['jordan.patel@example.com']->id,
            'status' => Ticket::STATUS_CLOSED,
            'due_at' => now()->subDay(),
            'started_at' => now()->subDays(3),
            'resolved_at' => now()->subDays(2),
            'closed_at' => now()->subDay(),
            'last_status_changed_at' => now()->subDay(),
        ]);

        $closedTicket->resolutionNotes()->create([
            'staff_member_id' => $staff['jordan.patel@example.com']->id,
            'author_name' => $staff['jordan.patel@example.com']->name,
            'note' => 'Cleared a malformed cache payload and confirmed exports succeed in a clean session.',
        ]);

        $closedTicket->addStatusHistory(
            fromStatus: null,
            toStatus: Ticket::STATUS_OPEN,
            actorName: $closedTicket->submitter_name,
            actorEmail: $closedTicket->submitter_email,
            note: 'Ticket submitted by requester.',
        );

        $closedTicket->addStatusHistory(
            fromStatus: Ticket::STATUS_OPEN,
            toStatus: Ticket::STATUS_IN_PROGRESS,
            actorName: $staff['jordan.patel@example.com']->name,
            staffMemberId: $staff['jordan.patel@example.com']->id,
            actorEmail: $staff['jordan.patel@example.com']->email,
        );

        $closedTicket->addStatusHistory(
            fromStatus: Ticket::STATUS_IN_PROGRESS,
            toStatus: Ticket::STATUS_RESOLVED,
            actorName: $staff['jordan.patel@example.com']->name,
            staffMemberId: $staff['jordan.patel@example.com']->id,
            actorEmail: $staff['jordan.patel@example.com']->email,
            note: 'Resolution validated internally.',
        );

        $closedTicket->addStatusHistory(
            fromStatus: Ticket::STATUS_RESOLVED,
            toStatus: Ticket::STATUS_CLOSED,
            actorName: $staff['jordan.patel@example.com']->name,
            staffMemberId: $staff['jordan.patel@example.com']->id,
            actorEmail: $staff['jordan.patel@example.com']->email,
            note: 'Closed after confirming the fix with the user.',
        );
    }
}
