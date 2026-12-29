<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHabitLogRequest;
use App\Http\Requests\UpdateHabitLogRequest;
use App\Models\Habit;
use App\Models\HabitLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HabitLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = HabitLog::whereHas('habit', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->with('habit')
            ->latest('log_date')
            ->get();

        return response()->json([
            'habit_logs' => $logs,
        ]);
    }

    public function store(StoreHabitLogRequest $request)
    {
        $validated = $request->validated();

        $habit = $request->user()
            ->habits()
            ->findOrFail($validated['habit_id']);

        $logDate = Carbon::parse($validated['log_date'])->toDateString();

        if ($habit->status !== 'active') {
            throw ValidationException::withMessages([
                'habit_id' => 'Logs can only be created for active habits.',
            ]);
        }

        if (
            Carbon::parse($logDate)->lt($habit->start_date) ||
            ($habit->end_date && Carbon::parse($logDate)->gt($habit->end_date))
        ) {
            throw ValidationException::withMessages([
                'log_date' => 'The selected date is outside the habit schedule.',
            ]);
        }

        $dayName = strtolower(Carbon::parse($logDate)->format('l'));

        if (! in_array($dayName, $habit->frequency_days, true)) {
            throw ValidationException::withMessages([
                'log_date' => 'This habit is not scheduled for the selected day.',
            ]);
        }

        if (Carbon::parse($logDate)->gt(now()->startOfDay())) {
            throw ValidationException::withMessages([
                'log_date' => 'You cannot record a habit log for a future date.',
            ]);
        }

        $log = DB::transaction(function () use ($habit, $logDate, $validated) {
            return $habit->habitLogs()->create([
                'log_date' => $logDate,
                'status' => $validated['status'],
            ]);
        });

        return response()->json([
            'message' => 'Habit log created successfully.',
            'habit_log' => $log->load('habit'),
        ], 201);
    }

    public function show(Request $request, HabitLog $habitLog)
    {
        abort_unless(
            $habitLog->habit->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'habit_log' => $habitLog->load('habit'),
        ]);
    }

    public function update(
        UpdateHabitLogRequest $request,
        HabitLog $habitLog
    ) {
        abort_unless(
            $habitLog->habit->user_id === $request->user()->id,
            404
        );

        if ($habitLog->status === 'missed' &&
            $request->validated('status') === 'completed') {
            throw ValidationException::withMessages([
                'status' => 'A missed habit log cannot be changed to completed.',
            ]);
        }

        $habitLog->update($request->validated());

        return response()->json([
            'message' => 'Habit log updated successfully.',
            'habit_log' => $habitLog->fresh()->load('habit'),
        ]);
    }

    public function destroy(Request $request, HabitLog $habitLog)
    {
        abort_unless(
            $habitLog->habit->user_id === $request->user()->id,
            404
        );

        $habitLog->delete();

        return response()->json([
            'message' => 'Habit log deleted successfully.',
        ]);
    }
}
