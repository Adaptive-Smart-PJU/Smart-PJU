<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\ConfigurationChangeAction;
use App\Models\OperationParameter;
use App\Services\OperationalHistoryService;

class OperationParameterObserver
{
    /**
     * @var array<int, string>
     */
    private const TRACKED_ATTRIBUTES = [
        'profile_name',
        'lux_threshold',
        'hysteresis_lux',
        'dim_intensity_percent',
        'bright_intensity_percent',
        'energy_saving_start_time',
        'energy_saving_end_time',
        'is_custom',
        'is_active',
    ];

    public function __construct(
        public readonly OperationalHistoryService $historyService,
    ) {}

    /**
     * Handle the OperationParameter "created" event.
     */
    public function created(OperationParameter $operationParameter): void
    {
        $snapshot = $this->extractCurrentSnapshot($operationParameter);

        $this->historyService->recordConfigurationChange(
            parameter: $operationParameter,
            action: ConfigurationChangeAction::Created,
            previousValues: null,
            newValues: $snapshot,
            changedFields: array_keys($snapshot),
        );
    }

    /**
     * Handle the OperationParameter "updated" event.
     */
    public function updated(OperationParameter $operationParameter): void
    {
        $changedFields = [];
        $previousValues = [];
        $newValues = [];

        foreach (self::TRACKED_ATTRIBUTES as $attribute) {
            if (! $operationParameter->wasChanged($attribute)) {
                continue;
            }

            $previous = $this->normalizeValue($attribute, $operationParameter->getOriginal($attribute));
            $current = $this->normalizeValue($attribute, $operationParameter->getAttribute($attribute));

            if ($previous === $current) {
                continue;
            }

            $changedFields[] = $attribute;
            $previousValues[$attribute] = $previous;
            $newValues[$attribute] = $current;
        }

        if ($changedFields === []) {
            return;
        }

        $isResetToDefault = ($operationParameter->wasChanged('is_custom') && ! $operationParameter->is_custom)
            || (
                $operationParameter->wasChanged('profile_name')
                && $operationParameter->profile_name === OperationParameter::safeDefaultAttributes()['profile_name']
                && ! $operationParameter->is_custom
            );

        $action = $isResetToDefault
            ? ConfigurationChangeAction::ResetToDefault
            : ConfigurationChangeAction::Updated;

        $this->historyService->recordConfigurationChange(
            parameter: $operationParameter,
            action: $action,
            previousValues: $previousValues,
            newValues: $newValues,
            changedFields: $changedFields,
        );
    }

    /**
     * Handle the OperationParameter "deleted" event.
     */
    public function deleted(OperationParameter $operationParameter): void
    {
        $snapshot = $this->extractCurrentSnapshot($operationParameter);

        $this->historyService->recordConfigurationChange(
            parameter: $operationParameter,
            action: ConfigurationChangeAction::Deleted,
            previousValues: $snapshot,
            newValues: null,
            changedFields: array_keys($snapshot),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function extractCurrentSnapshot(OperationParameter $operationParameter): array
    {
        $snapshot = [];

        foreach (self::TRACKED_ATTRIBUTES as $attribute) {
            $snapshot[$attribute] = $this->normalizeValue(
                $attribute,
                $operationParameter->getAttribute($attribute),
            );
        }

        return $snapshot;
    }

    private function normalizeValue(string $attribute, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($attribute) {
            'lux_threshold', 'hysteresis_lux' => (float) $value,
            'dim_intensity_percent', 'bright_intensity_percent' => (int) $value,
            'is_custom', 'is_active' => (bool) $value,
            default => (string) $value,
        };
    }
}
