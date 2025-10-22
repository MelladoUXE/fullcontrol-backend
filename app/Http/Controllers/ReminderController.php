<?php

namespace App\Http\Controllers;

use App\Services\ReminderService;
use App\Models\Reminder;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function __construct(
        private ReminderService $reminderService
    ) {}

    public function index()
    {
        $reminders = $this->reminderService->getAll();
        
        return response()->json($reminders);
    }

    public function show(int $id)
    {
        $reminder = $this->reminderService->getById($id);
        
        return response()->json($reminder);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'type' => 'required|string|in:' . implode(',', array_keys(Reminder::TYPES)),
            'frequency' => 'required|string|in:' . implode(',', array_keys(Reminder::FREQUENCIES)),
            'time' => 'required|date_format:H:i',
            'days' => 'nullable|array',
            'days.*' => 'integer|between:1,7',
            'day_of_month' => 'nullable|integer|between:1,31',
            'message' => 'nullable|string|max:500',
            'recipients' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $reminder = $this->reminderService->create($validated);
        
        return response()->json($reminder, 201);
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'type' => 'string|in:' . implode(',', array_keys(Reminder::TYPES)),
            'frequency' => 'string|in:' . implode(',', array_keys(Reminder::FREQUENCIES)),
            'time' => 'date_format:H:i',
            'days' => 'nullable|array',
            'days.*' => 'integer|between:1,7',
            'day_of_month' => 'nullable|integer|between:1,31',
            'message' => 'nullable|string|max:500',
            'recipients' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $reminder = $this->reminderService->update($id, $validated);
        
        return response()->json($reminder);
    }

    public function destroy(int $id)
    {
        $this->reminderService->delete($id);
        
        return response()->json(['message' => 'Recordatorio eliminado correctamente']);
    }

    public function toggleActive(int $id)
    {
        $reminder = $this->reminderService->toggleActive($id);
        
        return response()->json($reminder);
    }

    public function types()
    {
        return response()->json(Reminder::TYPES);
    }

    public function frequencies()
    {
        return response()->json(Reminder::FREQUENCIES);
    }
}

