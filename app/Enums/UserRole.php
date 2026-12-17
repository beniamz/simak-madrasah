<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Bendahara = 'bendahara';
    case PetugasPembayaran = 'petugas_pembayaran';
    case KepalaMadrasah = 'kepala_madrasah';
    case OrangTua = 'orang_tua';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Bendahara => 'Bendahara',
            self::PetugasPembayaran => 'Petugas Pembayaran',
            self::KepalaMadrasah => 'Kepala Madrasah',
            self::OrangTua => 'Orang Tua/Wali',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function adminRoleNames(): array
    {
        return [
            self::SuperAdmin->value,
            self::Bendahara->value,
            self::PetugasPembayaran->value,
            self::KepalaMadrasah->value,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $role) {
            $options[$role->value] = $role->label();
        }

        return $options;
    }
}
