<?php

namespace App\Http\Requests\Contacts;

use App\Models\Contact;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared by create and update. Email and phone are unique inside the current workspace only.
 */
class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => Contact::normalizePhone($this->input('phone'))]);
        }

        if ($this->filled('email')) {
            $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $workspaceId = app(CurrentWorkspace::class)->id();
        $contact = $this->route('contact');
        $required = $contact ? 'sometimes' : 'required';

        $uniqueInWorkspace = fn (string $column) => Rule::unique('contacts', $column)
            ->where('workspace_id', $workspaceId)
            ->ignore($contact?->getKey());

        return [
            'name' => [$required, 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', $uniqueInWorkspace('email')],
            'phone' => ['nullable', 'string', 'regex:/^\+[1-9]\d{7,14}$/', $uniqueInWorkspace('phone')],
            'company' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'The phone must be in international format, e.g. +5511999998888.',
        ];
    }
}
