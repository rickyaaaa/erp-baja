<?php

namespace App\Modules\Core\Http;

/** Merapikan isian form (Rupiah berformat, baris item JSON) lalu memvalidasinya. */
class Input
{
    public static function validate(array $rules, array $money = [], array $json = []): array
    {
        $request = request();
        $clean = [];
        foreach ($money as $k) {
            $clean[$k] = (int) preg_replace('/\D/', '', (string) $request->input($k));
        }
        foreach ($json as $k) {
            $value = $request->input($k);
            $clean[$k] = is_string($value) ? json_decode($value, true) : $value;
        }
        $request->merge($clean);

        $data = $request->validate($rules);
        // Isian form selalu berupa teks; samakan tipenya dengan aturannya
        foreach ($rules as $k => $rule) {
            if (isset($data[$k]) && is_scalar($data[$k])) {
                $data[$k] = match (true) {
                    in_array('integer', $rule, true) => (int) $data[$k],
                    in_array('numeric', $rule, true) => (float) $data[$k],
                    default => $data[$k],
                };
            }
        }

        return $data;
    }
}
