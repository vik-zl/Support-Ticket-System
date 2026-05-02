@extends('layouts.app', ['title' => 'Ticket Dashboard'])

@section('content')
    <section class="grid grid-4" style="margin-bottom: 1rem;">
        <article class="card">
            <span class="stat-value">{{ $summary['total'] }}</span>
            <span class="stat-label">Total tickets</span>
        </article>
        <article class="card">
            <span class="stat-value">{{ $summary['open'] }}</span>
            <span class="stat-label">Open tickets</span>
        </article>
        <article class="card">
            <span class="stat-value">{{ $summary['in_progress'] }}</span>
            <span class="stat-label">In progress</span>
        </article>
        <article class="card">
            <span class="stat-value">{{ $summary['overdue'] }}</span>
            <span class="stat-label">Overdue tickets</span>
        </article>
    </section>

    <section class="card" style="margin-bottom: 1rem;">
        <h2 class="page-title" style="font-size: 1.35rem;">Search and filter</h2>
        <p class="subtle">Search by ticket number, subject, requester, email, status, category, or priority.</p>
        <form method="GET" action="{{ route('tickets.index') }}" class="grid-form" style="margin-top: 1rem;">
            <div class="grid grid-2">
                <div class="field">
                    <label for="q">Search</label>
                    <input id="q" name="q" type="text" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, subject, name, or email">
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category'] ?? '') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="priority">Priority</label>
                    <select id="priority" name="priority">
                        <option value="">All priorities</option>
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority->id }}" @selected(($filters['priority'] ?? '') == $priority->id)>{{ $priority->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="chip-row">
                <label class="chip chip-muted">
                    <input type="checkbox" name="overdue" value="1" @checked(($filters['overdue'] ?? '') === '1') style="width: auto; margin-right: 0.5rem;">
                    Overdue only
                </label>
                <button type="submit">Apply filters</button>
                <a class="button button-secondary" href="{{ route('tickets.index') }}">Clear</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div style="display: flex; justify-content: space-between; gap: 1rem; align-items: end; margin-bottom: 1rem; flex-wrap: wrap;">
            <div>
                <h2 class="page-title" style="font-size: 1.35rem;">Ticket list</h2>
                <p class="subtle">Deadlines come from the selected priority. Tickets past the deadline are marked overdue.</p>
            </div>
            <a class="button button-primary" href="{{ route('tickets.create') }}">Create ticket</a>
        </div>

        @if ($tickets->isEmpty())
            <p class="subtle">No tickets matched the current filters.</p>
        @else
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Requester</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Deadline</th>
                            <th>Assigned</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tickets as $ticket)
                            <tr>
                                <td>
                                    <strong>{{ $ticket->reference }}</strong>
                                    <div>{{ $ticket->subject }}</div>
                                </td>
                                <td>
                                    {{ $ticket->submitter_name }}
                                    <div class="meta">{{ $ticket->submitter_email }}</div>
                                </td>
                                <td>{{ $ticket->category->name }}</td>
                                <td>
                                    {{ $ticket->priority->name }}
                                    <div class="meta">{{ $ticket->priority->sla_hours }} hour SLA</div>
                                </td>
                                <td>
                                    <div class="chip-stack">
                                        <span class="chip {{ $ticket->status === 'closed' ? 'chip-muted' : '' }}">{{ $ticket->status_label }}</span>
                                        @if ($ticket->is_overdue)
                                            <span class="chip chip-danger">Overdue</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    {{ $ticket->due_at->format('M j, Y g:i A') }}
                                    <div class="meta">{{ $ticket->due_at->diffForHumans() }}</div>
                                </td>
                                <td>{{ $ticket->assignedStaffMember?->name ?? 'Unassigned' }}</td>
                                <td>
                                    <a class="button button-secondary" href="{{ route('tickets.show', $ticket) }}">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem;">
                {{ $tickets->links() }}
            </div>
        @endif
    </section>
@endsection
