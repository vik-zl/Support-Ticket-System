# Support Ticket System

This is our Laravel subsystem for Team Option 6 from the W26 final project brief.

## Scope

Users submit support requests with their name and email. Staff members then move the ticket through this workflow:

`open -> in progress -> resolved -> closed`

## What the system does

- Create a support ticket with name and email
- Choose a category and priority
- Move the ticket through the required status flow
- Add resolution notes
- Search and filter tickets
- Show overdue tickets

## Business rules implemented

- Priority determines the expected deadline through an SLA value stored in the `priorities` table.
- Overdue tickets are flagged automatically when the deadline passes and the ticket is not closed.
- A ticket cannot be closed unless it already has a resolution note, or one is submitted during the close action.
- Closed tickets can be reopened only once and only within 72 hours of closure.
- Workflow states cannot be skipped.

## Subsystem tables

1. `categories`
2. `priorities`
3. `staff_members`
4. `tickets`
5. `ticket_status_histories`
6. `resolution_notes`

## Relationships

- One category has many tickets.
- One priority has many tickets.
- One staff member can be assigned to many tickets.
- One ticket has many status history records.
- One ticket has many resolution notes.
- One staff member can author many resolution notes and status history entries.

## Computed / dynamic features

- `tickets.due_at` is calculated from the selected priority SLA.
- `Ticket::is_overdue` is computed dynamically from `due_at` and `status`.
- Search and filtering are available for text, status, category, priority, and overdue state.

## Routes

- `GET /tickets` dashboard, filters, and ticket list
- `GET /tickets/create` submit form
- `POST /tickets` create a new ticket
- `GET /tickets/{ticket}` ticket detail page
- `POST /tickets/{ticket}/transition` workflow update
- `POST /tickets/{ticket}/notes` add a resolution note

## Installation

1. Run `composer install`
2. Ensure `database/database.sqlite` exists
3. Run `php artisan key:generate`
4. Run `php artisan migrate --seed`
5. Run `php artisan serve`

## Seed data

The seeder creates:

- 4 categories
- 4 priorities with SLA deadlines
- 3 staff members
- 3 sample tickets in different states

## Testing

Run:

```bash
php artisan test
```

Included feature tests cover:

- SLA-based deadline calculation
- blocking closure without a resolution note
- blocking invalid reopen attempts
- allowing a valid reopen under the defined rules
