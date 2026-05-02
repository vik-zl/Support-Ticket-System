<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResolutionNoteRequest;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;

class ResolutionNoteController extends Controller
{
    public function store(StoreResolutionNoteRequest $request, Ticket $ticket): RedirectResponse
    {
        $staffMember = StaffMember::query()->findOrFail($request->integer('staff_member_id'));

        $ticket->resolutionNotes()->create([
            'staff_member_id' => $staffMember->id,
            'author_name' => $staffMember->name,
            'note' => $request->string('note')->toString(),
        ]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Resolution note added successfully.');
    }
}
