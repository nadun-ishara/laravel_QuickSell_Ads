<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Used to add and to edit a staff member. */
class SaveStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower($this->email)]);
        }
    }

    public function rules(): array
    {
        $member = $this->route('user');
        $ownAccount = $member && $this->user()->is($member);

        // Adding staff can also promote someone who already has a customer account
        $existing = $this->promotesExistingUser();

        return [
            'name' => $existing ? ['exclude'] : ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $existing
                ? Rule::exists(User::class, 'email')->where('role_id', Role::where('slug', 'user')->value('id'))
                : Rule::unique(User::class)->ignore($member?->id)],
            // Admins can't change their own role, so there is always at least one admin
            'role' => $ownAccount ? ['exclude'] : ['required', Rule::in(['admin', 'moderator'])],
            // Extra details, only on the edit page
            'job_title' => ! $member ? ['exclude'] : ['nullable', 'string', 'max:100'],
            'phone' => ! $member ? ['exclude'] : ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{7,}$/'],
            'permissions' => ['exclude_unless:role,moderator', 'required', 'array'],
            'permissions.*' => [Rule::in(array_keys(Staff::PAGES))],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email already has an account. Choose "Existing user" to make them staff.',
            'email.exists' => 'No customer account uses this email.',
            'phone.regex' => 'Please enter a valid phone number.',
            'permissions.required' => 'Choose at least one page this moderator can open.',
        ];
    }

    public function promotesExistingUser(): bool
    {
        return ! $this->route('user') && $this->input('account') === 'existing';
    }

    /** Fields for the users table. */
    public function userData(): array
    {
        $data = $this->safe()->only(['name', 'email']);

        if ($role = $this->validated('role')) {
            $data['role_id'] = Role::where('slug', $role)->value('id');
        }

        return $data;
    }

    /** Fields for the staff table. */
    public function staffData(): array
    {
        $data = ['job_title' => $this->validated('job_title'), 'phone' => $this->validated('phone')];

        if ($permissions = $this->validated('permissions')) {
            $data['permissions'] = array_values(array_unique($permissions));
        }

        return $data;
    }
}
