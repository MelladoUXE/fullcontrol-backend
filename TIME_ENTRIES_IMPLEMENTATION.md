# Time Entries System - Implementation Summary

## Overview
Complete time tracking system with clock in/out functionality and break management using the Repository + Service + Controller + Laravel Data pattern.

## Database Structure

### Time Entries Table
- **Fields:**
  - `id`: Primary key
  - `user_id`: Foreign key to users
  - `company_id`: Foreign key to companies
  - `date`: Date of the entry
  - `clock_in`: Timestamp when user clocked in
  - `clock_out`: Timestamp when user clocked out (nullable)
  - `total_worked_minutes`: Calculated minutes worked (excluding breaks)
  - `type`: Enum (regular, overtime, remote, on_site)
  - `status`: Enum (active, completed, approved, rejected)
  - `notes`: Optional notes
  - `location`: Optional location
  - `ip_address`: IP address of the user
  - `created_by`: User who created the entry
  - `approved_by`: User who approved/rejected (nullable)
  - `approved_at`: Timestamp of approval/rejection (nullable)

### Breaks Table
- **Fields:**
  - `id`: Primary key
  - `time_entry_id`: Foreign key to time_entries
  - `break_start`: Timestamp when break started
  - `break_end`: Timestamp when break ended (nullable)
  - `duration_minutes`: Calculated break duration
  - `type`: Enum (meal, rest, personal, other)
  - `notes`: Optional notes

## Architecture Components

### 1. Models
- **TimeEntry** (`app/Models/TimeEntry.php`)
  - Relationships: belongsTo User, Company, Creator, Approver; hasMany WorkBreak
  - Method: `calculateWorkedMinutes()` - Calculates total worked time minus breaks

- **WorkBreak** (`app/Models/WorkBreak.php`)
  - Relationship: belongsTo TimeEntry
  - Method: `calculateDuration()` - Calculates break duration

### 2. DTOs (Laravel Data)
Located in `app/Data/TimeEntry/`:

- **ClockInData**: type, notes, location
- **ClockOutData**: time_entry_id, notes
- **TimeEntryData**: Full time entry with nested breaks array
- **StartBreakData**: time_entry_id, type, notes
- **EndBreakData**: break_id, notes

### 3. Repositories
- **TimeEntryRepositoryInterface** (`app/Repositories/Contracts/TimeEntryRepositoryInterface.php`)
  - Methods: findById, create, update, delete, findActiveByUser, findByUserAndDateRange, findByCompanyAndDateRange

- **TimeEntryRepository** (`app/Repositories/TimeEntryRepository.php`)
  - Implements all interface methods with eager loading of relationships

- **WorkBreakRepositoryInterface** (`app/Repositories/Contracts/WorkBreakRepositoryInterface.php`)
  - Methods: findById, create, update, delete, findActiveByTimeEntry, findByTimeEntry

- **WorkBreakRepository** (`app/Repositories/WorkBreakRepository.php`)
  - Implements all interface methods

### 4. Service Layer
**TimeEntryService** (`app/Services/TimeEntryService.php`)

Business logic methods:
- `clockIn()` - Create new time entry (checks for existing active entry)
- `clockOut()` - End time entry (checks for active breaks, calculates worked minutes)
- `startBreak()` - Start a break (validates time entry, checks for active breaks)
- `endBreak()` - End a break (calculates duration)
- `getUserTimeEntries()` - Get entries for a user in date range
- `getCompanyTimeEntries()` - Get entries for a company in date range
- `getActiveEntry()` - Get current user's active entry
- `approveTimeEntry()` - Approve a completed entry
- `rejectTimeEntry()` - Reject a completed entry

### 5. Controller
**TimeEntryController** (`app/Http/Controllers/TimeEntryController.php`)

Endpoints:
- `POST /api/time-entries/clock-in` - Clock in
- `POST /api/time-entries/clock-out` - Clock out
- `POST /api/time-entries/break/start` - Start break
- `POST /api/time-entries/break/end` - End break
- `GET /api/time-entries/active` - Get active entry
- `GET /api/time-entries/my-entries` - Get my entries (with date filters)
- `GET /api/time-entries/user/{userId}` - Get user entries (admin)
- `GET /api/time-entries/company` - Get company entries (with date filters)
- `POST /api/time-entries/{timeEntryId}/approve` - Approve entry
- `POST /api/time-entries/{timeEntryId}/reject` - Reject entry

## API Routes
All routes are protected with `auth:sanctum` middleware.

### Clock In/Out
```http
POST /api/time-entries/clock-in
Body: { "type": "regular", "notes": "...", "location": "..." }

POST /api/time-entries/clock-out
Body: { "time_entry_id": 1, "notes": "..." }
```

### Break Management
```http
POST /api/time-entries/break/start
Body: { "time_entry_id": 1, "type": "meal", "notes": "..." }

POST /api/time-entries/break/end
Body: { "break_id": 1, "notes": "..." }
```

### Query Entries
```http
GET /api/time-entries/active
GET /api/time-entries/my-entries?start_date=2025-01-01&end_date=2025-01-31
GET /api/time-entries/user/{userId}?start_date=2025-01-01&end_date=2025-01-31
GET /api/time-entries/company?start_date=2025-01-01&end_date=2025-01-31
```

### Approval
```http
POST /api/time-entries/{timeEntryId}/approve
POST /api/time-entries/{timeEntryId}/reject
Body: { "notes": "..." }
```

## Business Rules

1. **Clock In:**
   - User cannot have multiple active time entries
   - Automatically captures: user_id, company_id, current date, IP address

2. **Clock Out:**
   - Only the owner can clock out their entry
   - Cannot clock out if there's an active break
   - Automatically calculates total worked minutes (clock_out - clock_in - total_break_time)

3. **Breaks:**
   - Multiple breaks per time entry allowed
   - Only one active break at a time per entry
   - Break duration calculated automatically on end
   - Cannot start break on completed entry

4. **Approval:**
   - Only completed entries can be approved/rejected
   - Approver must be from the same company
   - Tracks who approved and when

## Dependency Injection
Repositories registered in `AppServiceProvider`:
```php
$this->app->bind(TimeEntryRepositoryInterface::class, TimeEntryRepository::class);
$this->app->bind(WorkBreakRepositoryInterface::class, WorkBreakRepository::class);
```

## Next Steps
1. ✅ Backend implementation complete
2. ⏳ Frontend integration needed:
   - Time tracking dashboard
   - Clock in/out buttons
   - Break management UI
   - Time entries list with filters
   - Approval interface for managers

## Testing
Test with existing user:
- Email: test@test.com
- Password: password123
- Company ID: 1

Example flow:
1. Login to get token
2. Clock in
3. Start break
4. End break
5. Clock out
6. View entries
