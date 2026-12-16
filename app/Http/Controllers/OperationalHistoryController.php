<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationalHistoryController extends Controller
{
    /**
     * Display combined sensor reading and configuration change history with date-range filtering (KAN-51 / KAN-82).
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => array_filter([
                'nullable',
                'date',
                $request->filled('start_date') ? 'after_or_equal:start_date' : null,
            ]),
        ]);

        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;

        $startAt = $this->parseDateBoundary($startDate, isStart: true);
        $endAt = $this->parseDateBoundary($endDate, isStart: false);

        $sensorQuery = DB::table('sensor_readings')
            ->leftJoin('lamps', 'sensor_readings.lamp_id', '=', 'lamps.id')
            ->select([
                'sensor_readings.id as record_id',
                DB::raw("'sensor_reading' as category"),
                'sensor_readings.recorded_at as recorded_at',
                'sensor_readings.lamp_id as lamp_id',
                'lamps.lamp_code as lamp_code',
                'lamps.name as lamp_name',
                'lamps.location as lamp_location',
                'sensor_readings.gateway_id as gateway_id',
                'sensor_readings.lux_value as lux_value',
                'sensor_readings.activity_detected as activity_detected',
                'sensor_readings.voltage_volt as voltage_volt',
                'sensor_readings.current_ampere as current_ampere',
                'sensor_readings.power_watt as power_watt',
                'sensor_readings.power_status as power_status',
                'sensor_readings.intensity_percent as intensity_percent',
                DB::raw('NULL as config_action'),
                DB::raw('NULL as config_profile_name'),
                DB::raw('NULL as config_summary'),
                DB::raw('NULL as actor_name'),
            ]);

        $this->applyDateRangeFilter($sensorQuery, 'sensor_readings.recorded_at', $startAt, $endAt);

        $configQuery = DB::table('configuration_logs')
            ->leftJoin('lamps', 'configuration_logs.lamp_id', '=', 'lamps.id')
            ->leftJoin('users', 'configuration_logs.user_id', '=', 'users.id')
            ->select([
                'configuration_logs.id as record_id',
                DB::raw("'configuration_change' as category"),
                'configuration_logs.recorded_at as recorded_at',
                'configuration_logs.lamp_id as lamp_id',
                'lamps.lamp_code as lamp_code',
                'lamps.name as lamp_name',
                'lamps.location as lamp_location',
                DB::raw('NULL as gateway_id'),
                DB::raw('NULL as lux_value'),
                DB::raw('NULL as activity_detected'),
                DB::raw('NULL as voltage_volt'),
                DB::raw('NULL as current_ampere'),
                DB::raw('NULL as power_watt'),
                DB::raw('NULL as power_status'),
                DB::raw('NULL as intensity_percent'),
                'configuration_logs.action as config_action',
                'configuration_logs.profile_name as config_profile_name',
                'configuration_logs.summary as config_summary',
                'users.name as actor_name',
            ]);

        $this->applyDateRangeFilter($configQuery, 'configuration_logs.recorded_at', $startAt, $endAt);

        $histories = DB::query()
            ->fromSub($sensorQuery->unionAll($configQuery), 'operational_histories')
            ->orderByDesc('recorded_at')
            ->orderByDesc('record_id')
            ->paginate(15)
            ->withQueryString();

        return view('operational-history.index', [
            'histories' => $histories,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'hasFilter' => filled($startDate) || filled($endDate),
        ]);
    }

    private function parseDateBoundary(?string $value, bool $isStart): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $parsed = Carbon::parse($value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value)) === 1) {
            return $isStart ? $parsed->startOfDay() : $parsed->endOfDay();
        }

        return $parsed;
    }

    private function applyDateRangeFilter(Builder $query, string $column, ?Carbon $startAt, ?Carbon $endAt): void
    {
        if ($startAt !== null) {
            $query->where($column, '>=', $startAt);
        }

        if ($endAt !== null) {
            $query->where($column, '<=', $endAt);
        }
    }
}
