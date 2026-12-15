<?php

namespace App\Http\Requests\Tickets;

use App\Enums\TicketPriority;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $workspaceId = app(CurrentWorkspace::class)->id();

        return [
            'subject' => ['required', 'string', 'max:255'],
            'contact_id' => ['required', 'string', Rule::exists('contacts', 'public_id')->where('workspace_id', $workspaceId)->whereNull('deleted_at')],
            'priority' => ['sometimes', Rule::enum(TicketPriority::class)],
            'assignee_id' => ['nullable', 'integer', Rule::exists('workspace_user', 'user_id')->where('workspace_id', $workspaceId)],
        ];
    }
}
