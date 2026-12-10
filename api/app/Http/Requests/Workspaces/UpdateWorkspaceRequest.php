<?php

namespace App\Http\Requests\Workspaces;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateWorkspaceRequest extends FormRequest
{
    /**
     * Returning the policy Response keeps its message and its 404 for non-members.
     */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('workspace'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all'],
        ];
    }
}
