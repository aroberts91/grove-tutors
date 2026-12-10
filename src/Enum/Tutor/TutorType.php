<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

enum TutorType: string
{
    case QualifiedTeacher     = 'qualified_teacher';
    case Graduate             = 'graduate';
    case PostgraduateStudent  = 'postgraduate_student';
    case UndergraduateStudent = 'undergraduate_student';

    public function label(): string
    {
        return match ($this) {
            self::QualifiedTeacher     => 'Qualified Teacher',
            self::Graduate             => 'Graduate',
            self::PostgraduateStudent  => 'Postgraduate Student',
            self::UndergraduateStudent => 'Undergraduate Student',
        };
    }
}
