<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Lamp;
use App\Models\OperationParameter;
use App\Services\FaultDetectionService;
use App\Services\OperationalHistoryService;
use App\Services\SmartLightingService;
use PHPUnit\Framework\TestCase;

class SmartLightingServiceTest extends TestCase
{
    private SmartLightingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SmartLightingService(
            new OperationalHistoryService,
            new FaultDetectionService,
        );
    }

    public function test_evaluate_power_status_turns_on_when_below_threshold(): void
    {
        $lamp = new Lamp(['power_status' => 'OFF']);
        $param = new OperationParameter([
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);
        $lamp->setRelation('operationParameter', $param);

        // Lux 10 < 25 (threshold) -> ON
        $result = $this->service->evaluatePowerStatusByLux($lamp, 10.0);
        $this->assertSame('ON', $result);
    }

    public function test_evaluate_power_status_turns_off_when_above_threshold_plus_hysteresis(): void
    {
        $lamp = new Lamp(['power_status' => 'ON']);
        $param = new OperationParameter([
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);
        $lamp->setRelation('operationParameter', $param);

        // Lux 50 > 25 + 15 = 40 -> OFF
        $result = $this->service->evaluatePowerStatusByLux($lamp, 50.0);
        $this->assertSame('OFF', $result);
    }

    public function test_evaluate_power_status_maintains_state_inside_hysteresis_band(): void
    {
        $lamp = new Lamp(['power_status' => 'ON']);
        $param = new OperationParameter([
            'lux_threshold' => 25.0,
            'hysteresis_lux' => 15.0,
        ]);
        $lamp->setRelation('operationParameter', $param);

        // Lux 30 is between 25 and 40 -> remains 'ON'
        $result = $this->service->evaluatePowerStatusByLux($lamp, 30.0);
        $this->assertSame('ON', $result);

        // If it was 'OFF', it remains 'OFF'
        $lamp->power_status = 'OFF';
        $resultOff = $this->service->evaluatePowerStatusByLux($lamp, 30.0);
        $this->assertSame('OFF', $resultOff);
    }

    public function test_evaluate_adaptive_intensity_returns_zero_when_off_or_inactive(): void
    {
        $lamp = new Lamp(['power_status' => 'OFF', 'is_active' => true]);
        $this->assertSame(0, $this->service->evaluateAdaptiveIntensity($lamp, true));

        $lampInactive = new Lamp(['power_status' => 'ON', 'is_active' => false]);
        $this->assertSame(0, $this->service->evaluateAdaptiveIntensity($lampInactive, true));
    }

    public function test_evaluate_adaptive_intensity_returns_bright_when_motion_detected(): void
    {
        $lamp = new Lamp(['power_status' => 'ON', 'is_active' => true]);
        $param = new OperationParameter([
            'dim_intensity_percent' => 30,
            'bright_intensity_percent' => 100,
        ]);
        $lamp->setRelation('operationParameter', $param);

        $this->assertSame(100, $this->service->evaluateAdaptiveIntensity($lamp, true));
    }

    public function test_evaluate_adaptive_intensity_returns_dim_when_no_motion(): void
    {
        $lamp = new Lamp(['power_status' => 'ON', 'is_active' => true]);
        $param = new OperationParameter([
            'dim_intensity_percent' => 35,
            'bright_intensity_percent' => 90,
        ]);
        $lamp->setRelation('operationParameter', $param);

        $this->assertSame(35, $this->service->evaluateAdaptiveIntensity($lamp, false));
    }
}
