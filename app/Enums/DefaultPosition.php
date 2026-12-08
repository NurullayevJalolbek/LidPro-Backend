<?php

namespace App\Enums;

enum DefaultPosition: string
{
    case RussianTeacher = 'Rus tili o‘qituvchisi';
    case EnglishTeacher = 'Ingliz tili o‘qituvchisi';
    case MathematicsTeacher = 'Matematika o‘qituvchisi';
    case BiologyTeacher = 'Biologiya o‘qituvchisi';
    case BranchManager = 'Filial menejeri';
    case ReceptionOperator = 'Qabul operatori';
    case Accountant = 'Buxgalter';
    case TechnicalSpecialist = 'Texnik mutaxassis';

    public function type(): PositionType
    {
        return match ($this) {
            self::RussianTeacher, self::EnglishTeacher, self::MathematicsTeacher, self::BiologyTeacher => PositionType::Teacher,
            self::BranchManager, self::ReceptionOperator, self::Accountant => PositionType::Administration,
            self::TechnicalSpecialist => PositionType::Technical,
        };
    }
}
