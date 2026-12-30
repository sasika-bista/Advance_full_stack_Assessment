<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHabitLogRequest;
use App\Http\Requests\UpdateHabitLogRequest;
use App\Models\HabitLog;
use App\Services\HabitLogService;
use Illuminate\Http\Request;
use Carbon\Carbon;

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

    public function store(
        StoreHabitLogRequest $request,
        HabitLogService $habitLogService
    ) {
        $validated = $request->validated();

        $habit = $request->user()
            ->habits()
            ->findOrFail($validated['habit_id']);

        $log = $habitLogService->createLog(
            $habit,
            Carbon::parse($validated['log_date'])->toDateString(),
            $validated['status']
        );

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
        HabitLog $habitLog,
        HabitLogService $habitLogService
    ) {
        abort_unless(
            $habitLog->habit->user_id === $request->user()->id,
            404
        );

        $updatedLog = $habitLogService->updateLog(
            $habitLog,
            $request->validated()
        );

        return response()->json([
            'message' => 'Habit log updated successfully.',
            'habit_log' => $updatedLog->load('habit'),
        ]);
    }

    public function destroy(
        Request $request,
        HabitLog $habitLog,
        HabitLogService $habitLogService
    ) {
        abort_unless(
            $habitLog->habit->user_id === $request->user()->id,
            404
        );

        $habitLogService->deleteLog($habitLog);

        return response()->json([
            'message' => 'Habit log deleted successfully.',
        ]);
    }
}
