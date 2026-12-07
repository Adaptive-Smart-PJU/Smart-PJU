<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\FaultType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFaultTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPengelola() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fault_type' => ['required', Rule::enum(FaultType::class)],
            'severity' => ['required', 'string', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'detected_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fault_type.required' => 'Jenis gangguan wajib dipilih.',
            'fault_type.enum' => 'Jenis gangguan tidak valid.',
            'severity.required' => 'Prioritas gangguan wajib dipilih.',
            'severity.in' => 'Prioritas gangguan tidak valid.',
            'title.required' => 'Indikasi gangguan wajib diisi.',
            'title.max' => 'Indikasi gangguan tidak boleh lebih dari 255 karakter.',
            'description.max' => 'Keterangan tidak boleh lebih dari 5000 karakter.',
            'detected_at.date' => 'Format waktu kejadian tidak valid.',
            'detected_at.before_or_equal' => 'Waktu kejadian tidak boleh di masa depan.',
        ];
    }
}
