<?php

namespace App\Enums;

enum CenterPermission: string
{
    case ViewCenter = 'center.view';
    case EditCenter = 'center.update';
    case ViewBranches = 'branches.view';
    case CreateBranch = 'branches.create';
    case EditBranch = 'branches.update';
    case ViewCompanies = 'companies.view';
    case ManageCompanies = 'companies.manage';
    case ViewStudents = 'students.view';
    case EditStudents = 'students.manage';
    case AssignStudents = 'students.assign';
    case StudentDocuments = 'students.documents';
    case StudentWorkbook = 'students.workbook';
    case ViewSchedule = 'schedule.view';
    case ManageSchedule = 'schedule.manage';
    case ViewLeads = 'leads.view';
    case ManageLeads = 'leads.manage';
    case ManageLeadSettings = 'leads.settings';
    case ManageAccess = 'access.manage';

    public function isDelegable(): bool
    {
        return match ($this) {
            self::ViewSchedule, self::ManageSchedule, self::ViewCenter, self::EditCenter, self::ViewBranches, self::EditBranch, self::ViewCompanies, self::ViewStudents, self::EditStudents, self::AssignStudents, self::ViewLeads, self::ManageLeads => true,
            self::CreateBranch, self::ManageCompanies, self::ManageAccess, self::StudentDocuments, self::StudentWorkbook, self::ManageLeadSettings => false,
        };
    }
}
