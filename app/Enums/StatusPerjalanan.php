<?php

namespace App\Enums;

enum StatusPerjalanan: string
{
    case MenungguDriver = 'menunggu_driver';
    case DriverMenujuLokasi = 'driver_menuju_lokasi';
    case SudahDijemput = 'sudah_dijemput';
    case SudahDiantar = 'sudah_diantar';

    public function label(): string
    {
        return match ($this) {
            self::MenungguDriver => 'Mencari driver',
            self::DriverMenujuLokasi => 'Driver menuju lokasi',
            self::SudahDijemput => 'Sudah dijemput',
            self::SudahDiantar => 'Sampai tujuan',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::MenungguDriver => '#64748B',
            self::DriverMenujuLokasi => '#29ABE2',
            self::SudahDijemput => '#0F4C81',
            self::SudahDiantar => '#6AB04C',
        };
    }

    public function position(): int
    {
        return match ($this) {
            self::MenungguDriver => 0,
            self::DriverMenujuLokasi => 1,
            self::SudahDijemput => 2,
            self::SudahDiantar => 3,
        };
    }
}
