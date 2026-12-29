<?php

namespace App\Enums;

enum UserRole: string
{
    case KetuaPkbm = 'ketua_pkbm';
    case OperatorDapodik = 'operator_dapodik';
    case Bendahara = 'bendahara';
    case StafTu = 'staf_tu';
    case AdminCms = 'admin_cms';
    case Tutor = 'tutor';
    case WargaBelajar = 'warga_belajar';
    case WaliWb = 'wali_wb';

    public function label(): string
    {
        return match ($this) {
            self::KetuaPkbm => 'Ketua PKBM',
            self::OperatorDapodik => 'Operator Dapodik',
            self::Bendahara => 'Bendahara',
            self::StafTu => 'Staf Tata Usaha',
            self::AdminCms => 'Admin Konten / CMS',
            self::Tutor => 'Tutor / Pendidik',
            self::WargaBelajar => 'Warga Belajar',
            self::WaliWb => 'Orang Tua / Wali WB',
        };
    }

    public function portalPath(): string
    {
        return match ($this) {
            self::KetuaPkbm,
            self::OperatorDapodik,
            self::Bendahara,
            self::StafTu,
            self::AdminCms => '/admin',
            self::Tutor => '/tutor',
            self::WargaBelajar,
            self::WaliWb => '/belajar',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function adminRoles(): array
    {
        return [
            self::KetuaPkbm->value,
            self::OperatorDapodik->value,
            self::Bendahara->value,
            self::StafTu->value,
            self::AdminCms->value,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function belajarRoles(): array
    {
        return [
            self::WargaBelajar->value,
            self::WaliWb->value,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function allValues(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
