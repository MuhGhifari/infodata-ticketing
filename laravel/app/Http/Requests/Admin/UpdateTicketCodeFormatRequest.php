<?php

namespace App\Http\Requests\Admin;

use App\Enums\TicketType;
use App\Support\TicketCode\TicketCodeFormat;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTicketCodeFormatRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $prefixes = $this->input('prefixes');

        if (is_array($prefixes)) {
            $this->merge([
                'prefixes' => array_map(fn (mixed $prefix): mixed => is_string($prefix) ? strtoupper(trim($prefix)) : $prefix, $prefixes),
            ]);
        }

        if (is_string($this->input('pattern'))) {
            $this->merge(['pattern' => trim($this->input('pattern'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'pattern' => ['required', 'string', 'max:100'],
            'digits' => ['required', 'integer', 'between:1,'.TicketCodeFormat::MAX_DIGITS],
            'prefixes' => ['required', 'array'],
        ];

        foreach (TicketType::cases() as $type) {
            $rules['prefixes.'.$type->value] = ['required', 'string', 'max:'.TicketCodeFormat::MAX_PREFIX_LENGTH];
        }

        return $rules;
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach ($this->ticketCodeFormat()->errors() as $error) {
                    $validator->errors()->add('pattern', $error);
                }
            },
        ];
    }

    public function ticketCodeFormat(): TicketCodeFormat
    {
        $prefixes = [];

        foreach (TicketType::cases() as $type) {
            $prefixes[$type->value] = (string) $this->input('prefixes.'.$type->value);
        }

        return new TicketCodeFormat((string) $this->input('pattern'), (int) $this->input('digits'), $prefixes);
    }
}
