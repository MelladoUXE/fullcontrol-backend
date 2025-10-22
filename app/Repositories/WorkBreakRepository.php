<?php

namespace App\Repositories;

use App\Models\WorkBreak;
use App\Repositories\Contracts\WorkBreakRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class WorkBreakRepository implements WorkBreakRepositoryInterface
{
    public function findById(int $id): ?WorkBreak
    {
        return WorkBreak::with('timeEntry')->find($id);
    }
    
    public function create(array $data): WorkBreak
    {
        return WorkBreak::create($data);
    }
    
    public function update(WorkBreak $workBreak, array $data): WorkBreak
    {
        $workBreak->update($data);
        return $workBreak->fresh('timeEntry');
    }
    
    public function delete(WorkBreak $workBreak): bool
    {
        return $workBreak->delete();
    }
    
    public function findActiveByTimeEntry(int $timeEntryId): ?WorkBreak
    {
        return WorkBreak::with('timeEntry')
            ->where('time_entry_id', $timeEntryId)
            ->whereNull('break_end')
            ->first();
    }
    
    public function findByTimeEntry(int $timeEntryId): Collection
    {
        return WorkBreak::with('timeEntry')
            ->where('time_entry_id', $timeEntryId)
            ->orderBy('break_start', 'asc')
            ->get();
    }
}