<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\RecapPeriodType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnergyRecapRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'period_type' => ['required', 'string', Rule::enum(RecapPeriodType::class)],
            'period_date' => ['required', 'date'],
            'lamp_id' => ['nullable', 'integer', 'exists:lamps,id'],
            'tariff_per_kwh' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }
}
