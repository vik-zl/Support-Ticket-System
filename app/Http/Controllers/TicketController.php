<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Models\Category;
use App\Models\Priority;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'category', 'priority', 'overdue']);

        $tickets = Ticket::query()
            ->with(['category', 'priority', 'assignedStaffMember'])
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'statusOptions' => Ticket::statusOptions(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'priorities' => Priority::query()->orderBy('sort_order')->get(),
            'summary' => [
                'total' => Ticket::count(),
                'open' => Ticket::where('status', Ticket::STATUS_OPEN)->count(),
                'in_progress' => Ticket::where('status', Ticket::STATUS_IN_PROGRESS)->count(),
                'overdue' => Ticket::where('status', '!=', Ticket::STATUS_CLOSED)->where('due_at', '<', now())->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('tickets.create', [
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'priorities' => Priority::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $priority = Priority::query()->findOrFail($validated['priority_id']);

        $ticket = Ticket::query()->create([
            ...$validated,
            'reference' => $this->generateReference(),
            'status' => Ticket::STATUS_OPEN,
            'due_at' => now()->addHours($priority->sla_hours),
            'last_status_changed_at' => now(),
        ]);

        $ticket->addStatusHistory(
            fromStatus: null,
            toStatus: Ticket::STATUS_OPEN,
            actorName: $ticket->submitter_name,
            actorEmail: $ticket->submitter_email,
            note: 'Ticket submitted by requester.',
        );

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Ticket submitted successfully. A staff member can now move it into progress.');
    }

    public function show(Ticket $ticket): View
    {
        $ticket->load([
            'category',
            'priority',
            'assignedStaffMember',
            'resolutionNotes.staffMember',
            'statusHistories.staffMember',
        ]);

        return view('tickets.show', [
            'ticket' => $ticket,
            'staffMembers' => StaffMember::query()->where('is_active', true)->orderBy('name')->get(),
            'statusOptions' => Ticket::statusOptions(),
            'allowedTransitions' => $ticket->nextAllowedStatuses(),
        ]);
    }

    private function generateReference(): string
    {
        do {
            $reference = 'TKT-' . now()->format('ymd') . '-' . Str::upper(Str::random(4));
        } while (Ticket::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
