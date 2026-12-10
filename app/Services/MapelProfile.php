<?php

namespace App\Services;

class MapelProfile
{
    /**
     * @return array{nama: string, kelompok: string, catatan: string, alias?: array<int, string>}
     */
    public static function resolve(?string $mataPelajaran): array
    {
        $input = trim((string) $mataPelajaran);
        $default = config('mapel.default', [
            'nama' => 'Umum',
            'kelompok' => 'teks',
            'catatan' => 'Gunakan bahasa Indonesia yang baku, jelas, dan sesuai konteks mata pelajaran pada soal sumber.',
        ]);

        if ($input === '') {
            return $default;
        }

        return self::matchEntry($input) ?? $default;
    }

    public static function nama(?string $mataPelajaran): string
    {
        $input = trim((string) $mataPelajaran);
        if ($input === '') {
            return (string) config('mapel.default.nama', 'Umum');
        }

        $matched = self::matchEntry($input);

        return $matched !== null ? (string) $matched['nama'] : $input;
    }

    /**
     * @return array{nama: string, kelompok: string, catatan: string, alias?: array<int, string>}|null
     */
    private static function matchEntry(string $input): ?array
    {
        foreach (config('mapel.daftar', []) as $entry) {
            $candidates = array_merge([$entry['nama']], $entry['alias'] ?? []);
            foreach ($candidates as $candidate) {
                $pattern = '/(?<![\p{L}\p{N}_])' . preg_quote((string) $candidate, '/') . '(?![\p{L}\p{N}_])/iu';
                if (preg_match($pattern, $input) === 1) {
                    return $entry;
                }
            }
        }

        return null;
    }

    public static function panduan(?string $mataPelajaran): string
    {
        $profile = self::resolve($mataPelajaran);

        return (string) ($profile['catatan'] ?? config('mapel.default.catatan', ''));
    }

    /**
     * @return array<int, array{nama: string, alias: array<int, string>, kelompok: string}>
     */
    public static function opsiUntukForm(): array
    {
        return array_values(array_map(
            static fn (array $entry): array => [
                'nama' => (string) $entry['nama'],
                'alias' => array_values($entry['alias'] ?? []),
                'kelompok' => (string) ($entry['kelompok'] ?? 'teks'),
            ],
            config('mapel.daftar', []),
        ));
    }
}
