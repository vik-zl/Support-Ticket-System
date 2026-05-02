@extends('layouts.app', ['title' => $ticket->reference])

@section('content')
    <section class="two-up">
        <article class="stack">
            <div class="card">
                <div style="display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; align-items: start;">
                    <div>
                        <div class="meta">{{ $ticket->reference }}</div>
                        <h2 class="page-title" style="font-size: 1.45rem;">{{ $ticket->subject }}</h2>
                        <p class="subtle">{{ $ticket->description }}</p>
                    </div>
                    <div class="chip-row">
                        <span class="chip">{{ $ticket->status_label }}</span>
                        @if ($ticket->is_overdue)
                            <span class="chip chip-danger">Overdue</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-2" style="margin-top: 1rem;">
                    <div>
                        <strong>Requester</strong>
                        <div class="meta">{{ $ticket->submitter_name }} - {{ $ticket->submitter_email }}</div>
                    </div>
                    <div>
                        <strong>Assigned staff</strong>
                        <div class="meta">{{ $ticket->assignedStaffMember?->name ?? 'Not assigned yet' }}</div>
                    </div>
                    <div>
                        <strong>Category</strong>
                        <div class="meta">{{ $ticket->category->name }}</div>
                    </div>
                    <div>
                        <strong>Priority</strong>
                        <div class="meta">{{ $ticket->priority->name }} - {{ $ticket->priority->sla_hours }} hour SLA</div>
                    </div>
                    <div>
                        <strong>Deadline</strong>
                        <div class="meta">{{ $ticket->due_at->format('M j, Y g:i A') }} ({{ $ticket->due_at->diffForHumans() }})</div>
                    </div>
                    <div>
                        <strong>Reopen rule</strong>
                        <div class="meta">
                            @if ($ticket->status === 'closed' && $ticket->reopen_deadline)
                                Reopen allowed until {{ $ticket->reopen_deadline->format('M j, Y g:i A') }}
                            @else
                                Closed tickets can be reopened only once within 72 hours.
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3 style="margin-top: 0;">Resolution notes</h3>
                <form method="POST" action="{{ route('tickets.notes.store', $ticket) }}" class="grid-form" style="margin-bottom: 1rem;">
                    @csrf
                    <div class="field">
                        <label for="note_staff_member_id">Staff member</label>
                        <select id="note_staff_member_id" name="staff_member_id" required>
                            <option value="">Choose a staff member</option>
                            @foreach ($staffMembers as $staffMember)
                                <option value="{{ $staffMember->id }}">{{ $staffMember->name }}{{ $staffMember->department ? ' - ' . $staffMember->department : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="note">Resolution note</label>
                        <textarea id="note" name="note" placeholder="Write the fix or solution here." required></textarea>
                    </div>
                    <button type="submit">Add resolution note</button>
                </form>

                <div class="stack">
                    @forelse ($ticket->resolutionNotes as $note)
                        <article style="padding-bottom: 1rem; border-bottom: 1px solid var(--line);">
                            <strong>{{ $note->author_name }}</strong>
                            <div class="meta">{{ $note->created_at->format('M j, Y g:i A') }}</div>
                            <p style="margin-bottom: 0;">{{ $note->note }}</p>
                        </article>
                    @empty
                        <p class="subtle">No resolution notes yet. A note is required before a ticket can be closed.</p>
                    @endforelse
                </div>
            </div>
        </article>

        <aside class="stack">
            <div class="card">
                <h3 style="margin-top: 0;">Workflow action</h3>
                @if (empty($allowedTransitions))
                    <p class="subtle">No more status changes are allowed for this ticket right now.</p>
                @else
                    <form method="POST" action="{{ route('tickets.transition', $ticket) }}" class="grid-form">
                        @csrf
                        <div class="field">
                            <label for="staff_member_id">Staff member</label>
                            <select id="staff_member_id" name="staff_member_id" required>
                                <option value="">Choose a staff member</option>
                                @foreach ($staffMembers as $staffMember)
                                    <option value="{{ $staffMember->id }}" @selected($ticket->assigned_staff_member_id === $staffMember->id)>{{ $staffMember->name }}{{ $staffMember->department ? ' - ' . $staffMember->department : '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="next_status">Next status</label>
                            <select id="next_status" name="next_status" required>
                                @foreach ($allowedTransitions as $transition)
                                    <option value="{{ $transition }}">{{ $statusOptions[$transition] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="transition_note">Transition comment</label>
                            <textarea id="transition_note" name="transition_note" placeholder="Explain why the status is changing."></textarea>
                        </div>

                        <div class="field">
                            <label for="resolution_note">Resolution note for this step</label>
                            <textarea id="resolution_note" name="resolution_note" placeholder="Optional most of the time, but required before closing if there is no note yet."></textarea>
                        </div>

                        <button type="submit">Update workflow</button>
                    </form>
                @endif
            </div>

            <div class="card">
                <h3 style="margin-top: 0;">Status history</h3>
                <ul class="timeline">
                    @foreach ($ticket->statusHistories as $history)
                        <li>
                            <strong>
                                {{ $history->from_status ? $statusOptions[$history->from_status] : 'Submitted' }}
                                to
                                {{ $statusOptions[$history->to_status] }}
                            </strong>
                            <div class="meta">
                                {{ $history->actor_name }}
                                @if ($history->actor_email)
                                    - {{ $history->actor_email }}
                                @endif
                                - {{ $history->created_at->format('M j, Y g:i A') }}
                            </div>
                            @if ($history->note)
                                <p style="margin-bottom: 0;">{{ $history->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </section>
@endsection
