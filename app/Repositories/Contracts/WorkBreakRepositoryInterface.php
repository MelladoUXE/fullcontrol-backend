<?php

namespace App\Repositories\Contracts;

use App\Models\WorkBreak;
use Illuminate\Database\Eloquent\Collection;

interface WorkBreakRepositoryInterface
{
    public function findById(int $id): ?WorkBreak;
    
    public function create(array $data): WorkBreak;
    
    public function update(WorkBreak $workBreak, array $data): WorkBreak;
    
    public function delete(WorkBreak $workBreak): bool;
    
    public function findActiveByTimeEntry(int $timeEntryId): ?WorkBreak;
    
    public function findByTimeEntry(int $timeEntryId): Collection;
}