<?php

namespace App\Services;

use App\Data\TimeEntry\ClockInData;
use App\Data\TimeEntry\ClockOutData;
use App\Data\TimeEntry\TimeEntryData;
use App\Data\TimeEntry\StartBreakData;
use App\Data\TimeEntry\EndBreakData;
use App\Models\TimeEntry;
use App\Models\WorkBreak;
use App\Repositories\Contracts\TimeEntryRepositoryInterface;
use App\Repositories\Contracts\WorkBreakRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TimeEntryService
{
    public function __construct(
        protected TimeEntryRepositoryInterface $timeEntryRepository,
        protected WorkBreakRepositoryInterface $workBreakRepository
    ) {}
    
    /**
     * Clock in - create new time entry
     */
    public function clockIn(ClockInData $data): TimeEntryData
    {
        // Check if user already has an active time entry
        $activeEntry = $this->timeEntryRepository->findActiveByUser(Auth::id());
        
        if ($activeEntry) {
            throw new \Exception('You already have an active time entry. Please clock out first.');
        }
        
        $timeEntry = $this->timeEntryRepository->create([
            'user_id' => Auth::id(),
            'company_id' => Auth::user()->company_id,
            'date' => now()->format('Y-m-d'),
            'clock_in' => now(),
            'type' => $data->type,
            'status' => 'active',
            'notes' => $data->notes,
            'location' => $data->location,
            'ip_address' => request()->ip(),
            'created_by' => Auth::id(),
        ]);
        
        return TimeEntryData::from($timeEntry);
    }
    
    /**
     * Clock out - end time entry
     */
    public function clockOut(ClockOutData $data): TimeEntryData
    {
        $timeEntry = $this->timeEntryRepository->findById($data->time_entry_id);
        
        if (!$timeEntry) {
            throw new \Exception('Time entry not found.');
        }
        
        if ($timeEntry->user_id !== Auth::id()) {
            throw new \Exception('You do not have permission to clock out this time entry.');
        }
        
        if ($timeEntry->clock_out) {
            throw new \Exception('This time entry has already been clocked out.');
        }
        
        // Check if there's an active break
        $activeBreak = $this->workBreakRepository->findActiveByTimeEntry($timeEntry->id);
        if ($activeBreak) {
            throw new \Exception('You have an active break. Please end the break before clocking out.');
        }
        
        DB::transaction(function () use ($timeEntry, $data) {
            // Calculate total worked minutes
            $clockOut = now();
            $totalMinutes = $timeEntry->clock_in->diffInMinutes($clockOut);
            
            // Subtract break time
            $totalBreakMinutes = $timeEntry->breaks->sum('duration_minutes');
            $workedMinutes = max(0, $totalMinutes - $totalBreakMinutes);
            
            $this->timeEntryRepository->update($timeEntry, [
                'clock_out' => $clockOut,
                'total_worked_minutes' => $workedMinutes,
                'status' => 'completed',
                'notes' => $data->notes ?? $timeEntry->notes,
            ]);
        });
        
        return TimeEntryData::from($timeEntry->fresh());
    }
    
    /**
     * Start a break
     */
    public function startBreak(StartBreakData $data): TimeEntryData
    {
        $timeEntry = $this->timeEntryRepository->findById($data->time_entry_id);
        
        if (!$timeEntry) {
            throw new \Exception('Time entry not found.');
        }
        
        if ($timeEntry->user_id !== Auth::id()) {
            throw new \Exception('You do not have permission to modify this time entry.');
        }
        
        if ($timeEntry->clock_out) {
            throw new \Exception('Cannot start a break on a completed time entry.');
        }
        
        // Check if there's already an active break
        $activeBreak = $this->workBreakRepository->findActiveByTimeEntry($timeEntry->id);
        if ($activeBreak) {
            throw new \Exception('You already have an active break. Please end it first.');
        }
        
        $this->workBreakRepository->create([
            'time_entry_id' => $timeEntry->id,
            'break_start' => now(),
            'type' => $data->type,
            'notes' => $data->notes,
        ]);
        
        return TimeEntryData::from($timeEntry->fresh());
    }
    
    /**
     * End a break
     */
    public function endBreak(EndBreakData $data): TimeEntryData
    {
        $workBreak = $this->workBreakRepository->findById($data->break_id);
        
        if (!$workBreak) {
            throw new \Exception('Break not found.');
        }
        
        if ($workBreak->timeEntry->user_id !== Auth::id()) {
            throw new \Exception('You do not have permission to modify this break.');
        }
        
        if ($workBreak->break_end) {
            throw new \Exception('This break has already been ended.');
        }
        
        DB::transaction(function () use ($workBreak, $data) {
            $breakEnd = now();
            $durationMinutes = $workBreak->break_start->diffInMinutes($breakEnd);
            
            $this->workBreakRepository->update($workBreak, [
                'break_end' => $breakEnd,
                'duration_minutes' => $durationMinutes,
                'notes' => $data->notes ?? $workBreak->notes,
            ]);
        });
        
        return TimeEntryData::from($workBreak->timeEntry->fresh());
    }
    
    /**
     * Get time entries for a user within a date range
     */
    public function getUserTimeEntries(int $userId, string $startDate, string $endDate): array
    {
        if (Auth::id() !== $userId && !Auth::user()->is_admin) {
            throw new \Exception('You do not have permission to view these time entries.');
        }
        
        $entries = $this->timeEntryRepository->findByUserAndDateRange(
            $userId,
            Carbon::parse($startDate),
            Carbon::parse($endDate)
        );
        
        return $entries->map(fn($entry) => TimeEntryData::from($entry))->toArray();
    }
    
    /**
     * Get time entries for a company within a date range
     */
    public function getCompanyTimeEntries(int $companyId, string $startDate, string $endDate): array
    {
        if (Auth::user()->company_id !== $companyId && !Auth::user()->is_admin) {
            throw new \Exception('You do not have permission to view these time entries.');
        }
        
        $entries = $this->timeEntryRepository->findByCompanyAndDateRange(
            $companyId,
            Carbon::parse($startDate),
            Carbon::parse($endDate)
        );
        
        return $entries->map(fn($entry) => TimeEntryData::from($entry))->toArray();
    }
    
    /**
     * Get active time entry for current user
     */
    public function getActiveEntry(): ?TimeEntryData
    {
        $entry = $this->timeEntryRepository->findActiveByUser(Auth::id());
        
        return $entry ? TimeEntryData::from($entry) : null;
    }
    
    /**
     * Approve a time entry
     */
    public function approveTimeEntry(int $timeEntryId): TimeEntryData
    {
        $timeEntry = $this->timeEntryRepository->findById($timeEntryId);
        
        if (!$timeEntry) {
            throw new \Exception('Time entry not found.');
        }
        
        if ($timeEntry->company_id !== Auth::user()->company_id) {
            throw new \Exception('You do not have permission to approve this time entry.');
        }
        
        if ($timeEntry->status !== 'completed') {
            throw new \Exception('Only completed time entries can be approved.');
        }
        
        $this->timeEntryRepository->update($timeEntry, [
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
        
        return TimeEntryData::from($timeEntry->fresh());
    }
    
    /**
     * Reject a time entry
     */
    public function rejectTimeEntry(int $timeEntryId, ?string $notes = null): TimeEntryData
    {
        $timeEntry = $this->timeEntryRepository->findById($timeEntryId);
        
        if (!$timeEntry) {
            throw new \Exception('Time entry not found.');
        }
        
        if ($timeEntry->company_id !== Auth::user()->company_id) {
            throw new \Exception('You do not have permission to reject this time entry.');
        }
        
        if ($timeEntry->status !== 'completed') {
            throw new \Exception('Only completed time entries can be rejected.');
        }
        
        $this->timeEntryRepository->update($timeEntry, [
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'notes' => $notes ?? $timeEntry->notes,
        ]);
        
        return TimeEntryData::from($timeEntry->fresh());
    }
}