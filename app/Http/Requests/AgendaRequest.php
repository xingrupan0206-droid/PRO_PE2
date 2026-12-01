<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

class AgendaRequest extends FormRequest
{
    protected $redirectRoute = 'agenda.index';

    public function authorize(): bool
    {
        $employee = $this->user()?->employee;
        $requestedEmployee = $this->route('employeeId');

        return $employee !== null
            && ($requestedEmployee === null || (string) $employee->getKey() === $requestedEmployee);
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Je hebt geen toegang tot deze agenda.');
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'view' => ['sometimes', 'required', 'in:day,week'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Kies een datum.',
            'date.date_format' => 'Gebruik een geldige datum in het formaat jaar-maand-dag.',
            'view.required' => 'Kies een dag- of weekweergave.',
            'view.in' => 'Kies een dag- of weekweergave.',
        ];
    }
}
