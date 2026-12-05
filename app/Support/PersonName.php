<?php

namespace App\Support;

use Illuminate\Support\Str;

class PersonName
{
    private const HIDDEN_CHARACTERS = '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u';

    public static function rules(): array
    {
        return ['required', 'string', 'min:2', 'max:100', 'not_regex:'.self::HIDDEN_CHARACTERS];
    }

    public static function fromExternal(?string $name, string $email): string
    {
        foreach ([$name, Str::before($email, '@')] as $candidate) {
            $clean = self::clean((string) $candidate);

            if (mb_strlen($clean) >= 2) {
                return $clean;
            }
        }

        return 'Pengguna';
    }

    private static function clean(string $value): string
    {
        $value = (string) preg_replace('/\p{Cf}/u', '', $value);
        $value = (string) preg_replace('/[\p{Cc}\p{Zl}\p{Zp}]/u', ' ', $value);

        return trim(Str::limit(Str::squish($value), 100, ''));
    }

    public static function messages(string $field = 'name'): array
    {
        return [
            $field.'.required' => 'Nama wajib diisi.',
            $field.'.string' => 'Nama wajib diisi.',
            $field.'.min' => 'Nama minimal 2 karakter.',
            $field.'.max' => 'Nama maksimal 100 karakter.',
            $field.'.not_regex' => 'Nama hanya boleh berisi satu baris teks biasa.',
        ];
    }
}
