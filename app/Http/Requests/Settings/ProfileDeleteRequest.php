<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
            'campaign_actions' => ['sometimes', 'array'],
            'campaign_actions.*' => ['required', 'integer', 'min:0'],
            'confirm_campaign_deletion' => ['exclude_without:campaign_actions', 'required', 'accepted'],
        ];
    }
}
