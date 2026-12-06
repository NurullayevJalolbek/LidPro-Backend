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
    case ManageAccess = 'access.manage';

    public function isDelegable(): bool
    {
        return match ($this) {
            self::ViewCenter, self::EditCenter, self::ViewBranches, self::EditBranch, self::ViewCompanies => true,
            self::CreateBranch, self::ManageCompanies, self::ManageAccess => false,
        };
    }
}
