<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Configuration page: mail sending settings. Super admins only (route middleware can:superadmin). */
class MailConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperadmin();
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'SendMail' => ['required', 'in:0,1'],
            'SenderEmail' => ['required', 'email', 'max:200'],
            'SenderName' => ['nullable', 'string', 'max:200'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'SenderEmail' => trim((string) $this->input('SenderEmail')),
            'SenderName' => trim((string) $this->input('SenderName')) ?: null,
        ]);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'SendMail' => 'send mail',
            'SenderEmail' => 'sender email',
            'SenderName' => 'sender name',
        ];
    }
}
