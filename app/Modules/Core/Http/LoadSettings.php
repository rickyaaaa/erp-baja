<?php

namespace App\Modules\Core\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Pengaturan dari database menimpa nilai bawaan config/retailops.php. */
class LoadSettings
{
    public function handle(Request $request, Closure $next)
    {
        foreach (DB::table('settings')->whereNull('branch_id')->pluck('value', 'key') as $key => $value) {
            config(["retailops.$key" => $value]);
        }

        return $next($request);
    }
}
