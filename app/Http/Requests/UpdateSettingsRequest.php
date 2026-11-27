<?php

namespace App\Http\Requests;

use App\Enums\Fuel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'octopus_api_key' => ['nullable', 'string', 'max:255'],
            'meters' => ['present', 'array', 'max:10'],
            'meters.*.fuel' => ['required', Rule::enum(Fuel::class)],
            'meters.*.point_number' => ['required', 'string', 'regex:/^\d+$/'],
            'meters.*.serial_number' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'meters.*.point_number.regex' => 'The meter point number must only contain digits.',
        ];
    }

    /**
     * Electricity meter points (MPANs) are 13 digits; gas meter points (MPRNs) are 6 to 10.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach ($this->input('meters', []) as $index => $meter) {
                    $fuel = Fuel::tryFrom($meter['fuel'] ?? '');
                    $length = strlen((string) ($meter['point_number'] ?? ''));

                    if ($fuel === Fuel::Electricity && $length !== 13) {
                        $validator->errors()->add("meters.{$index}.point_number", 'An electricity MPAN is 13 digits.');
                    }

                    if ($fuel === Fuel::Gas && ($length < 6 || $length > 10)) {
                        $validator->errors()->add("meters.{$index}.point_number", 'A gas MPRN is 6 to 10 digits.');
                    }
                }
            },
        ];
    }
}
