<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\FaultType;
use App\Enums\NotificationStatus;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexFaultNotificationRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'severity' => ['nullable', 'string', Rule::in(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'])],
            'fault_type' => ['nullable', 'string', Rule::enum(FaultType::class)],
            'ticket_status' => ['nullable', 'string', Rule::enum(TicketStatus::class)],
            'notification_status' => ['nullable', 'string', Rule::enum(NotificationStatus::class)],
        ];
    }
}
