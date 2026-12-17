<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;

/** Cabang aktif. Null berarti semua cabang (hanya owner). */
class BranchContext
{
    /** Apakah fitur cabang dinyalakan. Saat mati, semua data dicatat ke toko pertama. */
    public static function multi(): bool
    {
        return config('retailops.multi_branch');
    }

    public static function canSwitch(): bool
    {
        return self::multi() && auth()->user()?->role === 'owner';
    }

    public static function id(): ?int
    {
        if (! self::multi()) {
            return array_key_first(Store::data()->branches);
        }

        return self::canSwitch() ? session('branch_id') : auth()->user()?->branch_id;
    }

    public static function current(): ?object
    {
        return self::id() ? Store::data()->branches[self::id()] : null;
    }

    public static function label(): string
    {
        return ! self::multi() ? config('retailops.company.name') : self::current()?->name ?? 'Semua cabang';
    }

    /** Cabang tempat dokumen baru dicatat: cabang akun, atau pilihan owner di form. */
    public static function forWrite(): int
    {
        $id = self::canSwitch() ? (int) (request()->input('branch_id') ?: self::id()) : (int) self::id();
        if (! (Store::data()->branches[$id]->is_active ?? false)) {
            Ledger::fail('Pilih cabang yang masih aktif.', 'branch_id');
        }

        return $id;
    }
}
