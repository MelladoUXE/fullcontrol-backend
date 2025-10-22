<?php

namespace App\Http\Controllers;

use App\Data\TimeEntry\ClockInData;
use App\Data\TimeEntry\ClockOutData;
use App\Data\TimeEntry\StartBreakData;
use App\Data\TimeEntry\EndBreakData;
use App\Services\TimeEntryService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimeEntryController extends Controller
{
    public function __construct(
        protected TimeEntryService $timeEntryService,
        protected NotificationService $notificationService
    ) {}
    
    /**
     * Clock in - start a new time entry
     */
    public function clockIn(Request $request): JsonResponse
    {
        try {
            $data = ClockInData::from($request->all());
            $timeEntry = $this->timeEntryService->clockIn($data);
            
            return response()->json([
                'success' => true,
                'message' => 'Clocked in successfully',
                'data' => $timeEntry
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Clock out - end time entry
     */
    public function clockOut(Request $request): JsonResponse
    {
        try {
            $data = ClockOutData::from($request->all());
            $timeEntry = $this->timeEntryService->clockOut($data);
            
            // Notificar a los managers de la compañía sobre el nuevo registro pendiente
            $user = auth()->user();
            $managers = \App\Models\User::where('company_id', $user->company_id)
                ->whereIn('role', ['manager', 'admin'])
                ->get();
            
            foreach ($managers as $manager) {
                $this->notificationService->notifyPendingApproval(
                    $manager->id,
                    $timeEntry->id,
                    $user->name
                );
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Clocked out successfully',
                'data' => $timeEntry
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Start a break
     */
    public function startBreak(Request $request): JsonResponse
    {
        try {
            $data = StartBreakData::from($request->all());
            $timeEntry = $this->timeEntryService->startBreak($data);
            
            return response()->json([
                'success' => true,
                'message' => 'Break started successfully',
                'data' => $timeEntry
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * End a break
     */
    public function endBreak(Request $request): JsonResponse
    {
        try {
            $data = EndBreakData::from($request->all());
            $timeEntry = $this->timeEntryService->endBreak($data);
            
            return response()->json([
                'success' => true,
                'message' => 'Break ended successfully',
                'data' => $timeEntry
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Get active time entry for current user
     */
    public function active(): JsonResponse
    {
        try {
            $timeEntry = $this->timeEntryService->getActiveEntry();
            
            return response()->json([
                'success' => true,
                'data' => $timeEntry
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Get time entries for current user
     */
    public function myEntries(Request $request): JsonResponse
    {
        try {
            $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
            $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));
            
            $entries = $this->timeEntryService->getUserTimeEntries(
                auth()->id(),
                $startDate,
                $endDate
            );
            
            return response()->json([
                'success' => true,
                'data' => $entries
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Get time entries for a specific user (admin only)
     */
    public function userEntries(Request $request, int $userId): JsonResponse
    {
        try {
            $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
            $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));
            
            $entries = $this->timeEntryService->getUserTimeEntries(
                $userId,
                $startDate,
                $endDate
            );
            
            return response()->json([
                'success' => true,
                'data' => $entries
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Get time entries for company
     */
    public function companyEntries(Request $request): JsonResponse
    {
        try {
            $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
            $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));
            
            $entries = $this->timeEntryService->getCompanyTimeEntries(
                auth()->user()->company_id,
                $startDate,
                $endDate
            );
            
            return response()->json([
                'success' => true,
                'data' => $entries
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Approve a time entry
     */
    public function approve(int $timeEntryId): JsonResponse
    {
        try {
            $timeEntry = $this->timeEntryService->approveTimeEntry($timeEntryId);
            
            return response()->json([
                'success' => true,
                'message' => 'Time entry approved successfully',
                'data' => $timeEntry
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    /**
     * Reject a time entry
     */
    public function reject(Request $request, int $timeEntryId): JsonResponse
    {
        try {
            $notes = $request->input('notes');
            $timeEntry = $this->timeEntryService->rejectTimeEntry($timeEntryId, $notes);
            
            return response()->json([
                'success' => true,
                'message' => 'Time entry rejected successfully',
                'data' => $timeEntry
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}