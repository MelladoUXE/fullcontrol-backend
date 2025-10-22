<?php

namespace App\Repositories\Contracts;

use App\Models\TimeEntry;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface TimeEntryRepositoryInterface
{
    public function findById(int $id): ?TimeEntry;
    
    public function create(array $data): TimeEntry;
    
    public function update(TimeEntry $timeEntry, array $data): TimeEntry;
    
    public function delete(TimeEntry $timeEntry): bool;
    
    public function findActiveByUser(int $userId): ?TimeEntry;
    
    public function findByUserAndDateRange(int $userId, Carbon $startDate, Carbon $endDate): Collection;
    
    public function findByCompanyAndDateRange(int $companyId, Carbon $startDate, Carbon $endDate): Collection;
    
    public function findPendingApprovalByCompany(int $companyId): Collection;
    
    public function findByStatus(string $status, ?int $companyId = null): Collection;
    
    public function approve(TimeEntry $timeEntry, int $approvedBy, ?string $notes = null): TimeEntry;
    
    public function reject(TimeEntry $timeEntry, int $approvedBy, ?string $notes = null): TimeEntry;
}