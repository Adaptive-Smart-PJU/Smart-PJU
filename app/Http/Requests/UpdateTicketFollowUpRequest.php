<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketFollowUpRequest extends FormRequest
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
            'inspection_result' => ['required', 'string', 'max:5000'],
            'repair_action' => ['nullable', 'string', 'max:5000'],
            'replaced_components' => ['nullable', 'string', 'max:500'],
            'inspected_at' => ['required', 'date', 'before_or_equal:now'],
            'status_after' => [
                'nullable',
                Rule::in(array_map(fn (TicketStatus $status): string => $status->value, TicketStatus::cases())),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'inspection_result.required' => 'Catatan hasil pemeriksaan lapangan wajib diisi.',
            'inspection_result.max' => 'Catatan pemeriksaan tidak boleh lebih dari 5000 karakter.',
            'repair_action.max' => 'Tindakan perbaikan tidak boleh lebih dari 5000 karakter.',
            'replaced_components.max' => 'Komponen yang diganti tidak boleh lebih dari 500 karakter.',
            'inspected_at.required' => 'Waktu pemeriksaan wajib diisi.',
            'inspected_at.date' => 'Format waktu pemeriksaan tidak valid.',
            'inspected_at.before_or_equal' => 'Waktu pemeriksaan tidak boleh di masa depan.',
            'status_after.in' => 'Status setelah tindak lanjut tidak valid.',
        ];
    }
}
