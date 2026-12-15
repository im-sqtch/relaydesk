<?php

namespace App\Http\Requests\Tickets;

use App\Enums\MessageType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketMessageRequest extends FormRequest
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
        return [
            'body' => ['required', 'string', 'max:20000'],
            'type' => ['sometimes', Rule::enum(MessageType::class)],
        ];
    }

    public function type(): MessageType
    {
        return MessageType::from($this->validated('type', MessageType::Reply->value));
    }
}
