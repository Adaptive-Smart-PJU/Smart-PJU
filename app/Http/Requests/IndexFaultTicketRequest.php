<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\FaultType;
use App\Enums\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexFaultTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(array_map(fn (TicketStatus $s): string => $s->value, TicketStatus::cases()))],
            'severity' => ['nullable', 'string', Rule::in(['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'])],
            'fault_type' => ['nullable', 'string', Rule::in(array_map(fn (FaultType $t): string => $t->value, FaultType::cases()))],
            'lamp_id' => ['nullable', 'integer', 'exists:lamps,id'],
        ];
    }
}
