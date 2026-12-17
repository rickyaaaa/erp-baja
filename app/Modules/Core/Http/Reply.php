<?php

namespace App\Modules\Core\Http;

/** Jawaban setelah aksi tulis: JSON untuk form di halaman, redirect biasa tanpa JavaScript. */
class Reply
{
    public static function ok(string $message, ?string $redirect = null)
    {
        session()->flash('toast', $message);

        return request()->expectsJson() ? response()->json(['message' => $message, 'redirect' => $redirect]) : ($redirect ? redirect($redirect) : back());
    }
}
