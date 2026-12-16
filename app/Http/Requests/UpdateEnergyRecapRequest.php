<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEnergyRecapRequest extends FormRequest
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
            'recalculate_from_sensors' => ['nullable', 'boolean'],
            'nominal_power_watt' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'baseline_energy_kwh' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'tariff_per_kwh' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'calculation_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nominal_power_watt.numeric' => 'Daya nominal lampu harus berupa angka.',
            'nominal_power_watt.min' => 'Daya nominal lampu tidak boleh bernilai negatif.',
            'baseline_energy_kwh.numeric' => 'Baseline mode selalu terang (kWh) harus berupa angka.',
            'baseline_energy_kwh.min' => 'Baseline mode selalu terang (kWh) tidak boleh bernilai negatif.',
            'tariff_per_kwh.numeric' => 'Tarif listrik per kWh harus berupa angka.',
            'tariff_per_kwh.min' => 'Tarif listrik per kWh tidak boleh bernilai negatif.',
            'calculation_notes.max' => 'Catatan perhitungan maksimal 1000 karakter.',
        ];
    }
}
