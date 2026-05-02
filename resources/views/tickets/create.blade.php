@extends('layouts.app', ['title' => 'Submit Ticket'])

@section('content')
    <section class="two-up">
        <article class="card">
            <h2 class="page-title" style="font-size: 1.45rem;">Submit a ticket</h2>
            <p class="subtle">Enter your information, choose the category and priority, and explain the issue.</p>

            <form method="POST" action="{{ route('tickets.store') }}" class="grid-form" style="margin-top: 1rem;">
                @csrf

                <div class="grid grid-2">
                    <div class="field">
                        <label for="submitter_name">Name</label>
                        <input id="submitter_name" name="submitter_name" type="text" value="{{ old('submitter_name') }}" required>
                    </div>
                    <div class="field">
                        <label for="submitter_email">Email</label>
                        <input id="submitter_email" name="submitter_email" type="email" value="{{ old('submitter_email') }}" required>
                    </div>
                    <div class="field">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Choose a category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="priority_id">Priority</label>
                        <select id="priority_id" name="priority_id" required>
                            <option value="">Choose a priority</option>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->id }}" @selected(old('priority_id') == $priority->id)>{{ $priority->name }} ({{ $priority->sla_hours }}h SLA)</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="subject">Subject</label>
                    <input id="subject" name="subject" type="text" value="{{ old('subject') }}" required>
                </div>

                <div class="field">
                    <label for="description">Issue description</label>
                    <textarea id="description" name="description" required>{{ old('description') }}</textarea>
                </div>

                <div class="chip-row">
                    <button type="submit">Create ticket</button>
                    <a class="button button-secondary" href="{{ route('tickets.index') }}">Back to dashboard</a>
                </div>
            </form>
        </article>

        <aside class="stack">
            <article class="card">
                <h3 style="margin-top: 0;">Workflow</h3>
                <div class="chip-row">
                    <span class="chip">Open</span>
                    <span class="chip">In Progress</span>
                    <span class="chip">Resolved</span>
                    <span class="chip">Closed</span>
                </div>
                <p class="subtle">Tickets move step by step. Closed tickets can only be reopened once within 72 hours.</p>
            </article>

            <article class="card">
                <h3 style="margin-top: 0;">Priority deadlines</h3>
                <div class="stack">
                    @foreach ($priorities as $priority)
                        <div>
                            <strong>{{ $priority->name }}</strong>
                            <div class="meta">Deadline: {{ $priority->sla_hours }} hours after the ticket is created or reopened.</div>
                        </div>
                    @endforeach
                </div>
            </article>
        </aside>
    </section>
@endsection
