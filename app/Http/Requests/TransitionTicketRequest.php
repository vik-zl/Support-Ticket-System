<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransitionTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'next_status' => ['required', 'in:open,in_progress,resolved,closed'],
            'staff_member_id' => ['required', 'exists:staff_members,id'],
            'transition_note' => ['nullable', 'string', 'max:1000'],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
