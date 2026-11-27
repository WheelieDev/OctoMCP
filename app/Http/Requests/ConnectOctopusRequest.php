<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConnectOctopusRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'octopus_api_key' => trim((string) $this->input('octopus_api_key')),
            'octopus_account_number' => strtoupper(trim((string) $this->input('octopus_account_number'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // A key that is already saved can be kept by leaving the field blank.
            'octopus_api_key' => [filled($this->user()->octopus_api_key) ? 'nullable' : 'required', 'string', 'max:255'],
            'octopus_account_number' => ['required', 'string', 'regex:/^A-[0-9A-F]{8}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'octopus_api_key.required' => 'Enter your Octopus API key.',
            'octopus_account_number.required' => 'Enter your Octopus account number.',
            'octopus_account_number.regex' => 'An Octopus account number looks like A-1234ABCD.',
        ];
    }

    public function apiKey(): string
    {
        return $this->filled('octopus_api_key')
            ? $this->string('octopus_api_key')->value()
            : $this->user()->octopus_api_key;
    }
}
