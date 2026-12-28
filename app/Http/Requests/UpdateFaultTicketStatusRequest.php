<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFaultTicketStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isTeknisi() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in(array_map(fn (TicketStatus $status): string => $status->value, TicketStatus::cases())),
            ],
            'resolution_note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status tiket wajib dipilih.',
            'status.in' => 'Status tiket tidak valid. Gunakan OPEN, IN_PROGRESS, atau RESOLVED.',
            'resolution_note.max' => 'Catatan penyelesaian tidak boleh lebih dari 5000 karakter.',
        ];
    }
}
