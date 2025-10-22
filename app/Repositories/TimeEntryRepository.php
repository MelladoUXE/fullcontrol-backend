<?php

namespace App\Repositories;

use App\Models\TimeEntry;
use App\Repositories\Contracts\TimeEntryRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class TimeEntryRepository implements TimeEntryRepositoryInterface
{
    public function findById(int $id): ?TimeEntry
    {
        return TimeEntry::with(['user', 'company', 'breaks', 'creator', 'approver'])->find($id);
    }
    
    public function create(array $data): TimeEntry
    {
        return TimeEntry::create($data);
    }
    
    public function update(TimeEntry $timeEntry, array $data): TimeEntry
    {
        $timeEntry->update($data);
        return $timeEntry->fresh(['user', 'company', 'breaks', 'creator', 'approver']);
    }
    
    public function delete(TimeEntry $timeEntry): bool
    {
        return $timeEntry->delete();
    }
    
    public function findActiveByUser(int $userId): ?TimeEntry
    {
        return TimeEntry::with(['user', 'company', 'breaks', 'creator', 'approver'])
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereNull('clock_out')
            ->first();
    }
    
    public function findByUserAndDateRange(int $userId, Carbon $startDate, Carbon $endDate): Collection
    {
        return TimeEntry::with(['user', 'company', 'breaks', 'creator', 'approver'])
            ->where('user_id', $userId)
            ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->orderBy('date', 'desc')
            ->orderBy('clock_in', 'desc')
            ->get();
    }
    
    public function findByCompanyAndDateRange(int $companyId, Carbon $startDate, Carbon $endDate): Collection
    {
        return TimeEntry::with(['user', 'company', 'breaks', 'creator', 'approver'])
            ->where('company_id', $companyId)
            ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->orderBy('date', 'desc')
            ->orderBy('clock_in', 'desc')
            ->get();
    }
    
    public function findPendingApprovalByCompany(int $companyId): Collection
    {
        return TimeEntry::with(['user', 'company', 'breaks', 'creator', 'approver'])
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->whereNull('approved_by')
            ->orderBy('date', 'desc')
            ->get();
    }
    
    public function findByStatus(string $status, ?int $companyId = null): Collection
    {
        $query = TimeEntry::with(['user', 'company', 'breaks', 'creator', 'approver'])
            ->where('status', $status);
        
        if ($companyId) {
            $query->where('company_id', $companyId);
        }
        
        return $query->orderBy('date', 'desc')->get();
    }
    
    public function approve(TimeEntry $timeEntry, int $approvedBy, ?string $notes = null): TimeEntry
    {
        $timeEntry->update([
            'status' => 'approved',
            'approved_by' => $approvedBy,
            'approved_at' => Carbon::now(),
            'notes' => $notes ?? $timeEntry->notes,
        ]);
        
        return $timeEntry->fresh(['user', 'company', 'breaks', 'creator', 'approver']);
    }
    
    public function reject(TimeEntry $timeEntry, int $approvedBy, ?string $notes = null): TimeEntry
    {
        $timeEntry->update([
            'status' => 'rejected',
            'approved_by' => $approvedBy,
            'approved_at' => Carbon::now(),
            'notes' => $notes ?? $timeEntry->notes,
        ]);
        
        return $timeEntry->fresh(['user', 'company', 'breaks', 'creator', 'approver']);
    }
}