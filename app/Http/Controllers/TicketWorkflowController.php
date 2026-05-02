<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransitionTicketRequest;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketWorkflowController extends Controller
{
    public function store(TransitionTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validated();
        $nextStatus = $validated['next_status'];
        $staffMember = StaffMember::query()->findOrFail($validated['staff_member_id']);
        $transitionNote = $validated['transition_note'] ?? null;
        $resolutionNote = $validated['resolution_note'] ?? null;

        $ticket->loadMissing(['priority', 'resolutionNotes']);

        if (! $ticket->canTransitionTo($nextStatus)) {
            throw ValidationException::withMessages([
                'next_status' => 'This transition is not allowed from the current ticket status.',
            ]);
        }

        if ($ticket->status === Ticket::STATUS_CLOSED && $nextStatus === Ticket::STATUS_OPEN && ! $ticket->canBeReopened()) {
            throw ValidationException::withMessages([
                'next_status' => 'Closed tickets can only be reopened once and only within 72 hours of closure.',
            ]);
        }

        if ($nextStatus === Ticket::STATUS_OPEN && blank($transitionNote)) {
            throw ValidationException::withMessages([
                'transition_note' => 'Please explain why this closed ticket is being reopened.',
            ]);
        }

        if (
            $nextStatus === Ticket::STATUS_CLOSED
            && ! $ticket->resolutionNotes()->exists()
            && blank($resolutionNote)
        ) {
            throw ValidationException::withMessages([
                'resolution_note' => 'A resolution note is required before a ticket can be closed.',
            ]);
        }

        DB::transaction(function () use ($ticket, $staffMember, $nextStatus, $transitionNote, $resolutionNote): void {
            $fromStatus = $ticket->status;

            if (filled($resolutionNote)) {
                $ticket->resolutionNotes()->create([
                    'staff_member_id' => $staffMember->id,
                    'author_name' => $staffMember->name,
                    'note' => $resolutionNote,
                ]);
            }

            $attributes = [
                'status' => $nextStatus,
                'assigned_staff_member_id' => $staffMember->id,
                'last_status_changed_at' => now(),
            ];

            if ($nextStatus === Ticket::STATUS_IN_PROGRESS) {
                $attributes['started_at'] = $ticket->started_at ?? now();
            }

            if ($nextStatus === Ticket::STATUS_RESOLVED) {
                $attributes['resolved_at'] = now();
            }

            if ($nextStatus === Ticket::STATUS_CLOSED) {
                $attributes['closed_at'] = now();
            }

            if ($fromStatus === Ticket::STATUS_CLOSED && $nextStatus === Ticket::STATUS_OPEN) {
                $attributes['reopened_at'] = now();
                $attributes['reopen_count'] = $ticket->reopen_count + 1;
                $attributes['due_at'] = now()->addHours($ticket->priority->sla_hours);
                $attributes['started_at'] = null;
                $attributes['resolved_at'] = null;
                $attributes['closed_at'] = null;
            }

            $ticket->update($attributes);

            $ticket->addStatusHistory(
                fromStatus: $fromStatus,
                toStatus: $nextStatus,
                actorName: $staffMember->name,
                staffMemberId: $staffMember->id,
                actorEmail: $staffMember->email,
                note: $transitionNote,
            );
        });

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Ticket workflow updated successfully.');
    }
}
