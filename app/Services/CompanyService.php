<?php

namespace App\Services;

use App\Data\Company\CompanyData;
use App\Data\Company\CreateCompanyData;
use App\Data\Company\UpdateCompanyData;
use App\Data\Company\UpdateCompanySettingsData;
use App\Repositories\Contracts\CompanyRepositoryInterface;
use Illuminate\Support\Collection;

class CompanyService
{
    public function __construct(
        private CompanyRepositoryInterface $companyRepository
    ) {}

    public function getAllCompanies(): Collection
    {
        return $this->companyRepository->getAll()
            ->map(fn($company) => CompanyData::fromModel($company));
    }

    public function getCompanyById(int $id): ?CompanyData
    {
        $company = $this->companyRepository->findById($id);
        
        return $company ? CompanyData::fromModel($company) : null;
    }

    public function createCompany(CreateCompanyData $data): CompanyData
    {
        $company = $this->companyRepository->create($data->toArray());
        
        return CompanyData::fromModel($company);
    }

    public function updateCompany(int $id, UpdateCompanyData $data): ?CompanyData
    {
        $company = $this->companyRepository->findById($id);
        
        if (!$company) {
            return null;
        }

        // Filtrar solo los valores no nulos
        $updateData = array_filter($data->toArray(), fn($value) => $value !== null);
        
        $updatedCompany = $this->companyRepository->update($company, $updateData);
        
        return CompanyData::fromModel($updatedCompany);
    }

    public function deleteCompany(int $id): bool
    {
        $company = $this->companyRepository->findById($id);
        
        if (!$company) {
            return false;
        }

        return $this->companyRepository->delete($company);
    }

    public function getActiveCompanies(): Collection
    {
        return $this->companyRepository->getActiveCompanies()
            ->map(fn($company) => CompanyData::fromModel($company));
    }

    public function updateCompanySettings(int $id, UpdateCompanySettingsData $data): ?CompanyData
    {
        $company = $this->companyRepository->findById($id);
        
        if (!$company) {
            return null;
        }

        // Filtrar solo los valores no nulos
        $updateData = array_filter($data->toArray(), fn($value) => $value !== null);
        
        $updatedCompany = $this->companyRepository->update($company, $updateData);
        
        return CompanyData::fromModel($updatedCompany);
    }

    public function getCompanySettings(int $id): ?array
    {
        $company = $this->companyRepository->findById($id);
        
        if (!$company) {
            return null;
        }

        return [
            'work_start_time' => $company->work_start_time,
            'work_end_time' => $company->work_end_time,
            'working_days' => $company->working_days,
            'overtime_multiplier' => $company->overtime_multiplier,
            'max_overtime_hours_per_day' => $company->max_overtime_hours_per_day,
            'max_overtime_hours_per_week' => $company->max_overtime_hours_per_week,
            'min_break_minutes' => $company->min_break_minutes,
            'max_break_minutes' => $company->max_break_minutes,
            'break_required' => $company->break_required,
            'holidays' => $company->holidays ?? [],
            'timezone' => $company->timezone,
        ];
    }
}