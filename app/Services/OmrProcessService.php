<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class OmrProcessService
{
    /**
     * Menghitung jumlah halaman PDF memakai pdfinfo bila tersedia, atau fallback pembacaan struktur PDF.
     */
    public function hitungHalamanPdf(string $pdfAbsolutePath): ?int
    {
        if (!is_file($pdfAbsolutePath)) {
            return null;
        }

        $pdfinfo = $this->resolvePopplerBinary('pdfinfo');
        if ($pdfinfo !== null) {
            try {
                $process = new Process([$pdfinfo, $pdfAbsolutePath]);
                $process->setTimeout(30);
                $process->run();

                if ($process->isSuccessful() && preg_match('/^Pages:\s*(\d+)/m', $process->getOutput(), $m)) {
                    return (int) $m[1];
                }
            } catch (\Throwable) {
                // Lanjut ke fallback regex struktur PDF
            }
        }

        $content = @file_get_contents($pdfAbsolutePath);
        if ($content === false) {
            return null;
        }

        $count = preg_match_all('/\/Type\s*\/Page\b(?!s)/', $content);

        return $count > 0 ? $count : null;
    }

    /**
     * Memecah berkas PDF multi-halaman menjadi gambar PNG menggunakan pdftoppm (sekitar 200 dpi).
     *
     * @return array<int, string> Daftar path absolut gambar PNG berurutan per halaman
     */
    public function pecahPdfKeGambar(string $pdfAbsolutePath, string $outputDir, ?int $maxPages = null): array
    {
        $maxPages = $maxPages ?? (int) config('omr.max_pages', 60);
        $dpi = (int) config('omr.dpi', 200);

        if (!is_file($pdfAbsolutePath)) {
            throw new RuntimeException('Berkas PDF lembar jawab tidak ditemukan di penyimpanan.');
        }

        $estimatedPages = $this->hitungHalamanPdf($pdfAbsolutePath);
        if ($estimatedPages !== null && $estimatedPages > $maxPages) {
            throw new RuntimeException(
                "Jumlah halaman PDF ({$estimatedPages} halaman) melebihi batas maksimal {$maxPages} halaman per unggahan."
            );
        }

        $pdftoppm = $this->resolvePopplerBinary('pdftoppm');
        if ($pdftoppm === null) {
            throw new RuntimeException(
                'Program pdftoppm (Poppler) belum terpasang di server. Pasang Poppler atau atur OMR_PDFTOPPM_BINARY di .env.'
            );
        }

        File::ensureDirectoryExists($outputDir);
        $prefix = rtrim($outputDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'halaman';

        $process = new Process([$pdftoppm, '-png', '-r', (string) $dpi, $pdfAbsolutePath, $prefix]);
        $process->setTimeout((int) config('omr.timeout', 120));

        try {
            $process->mustRun();
        } catch (ProcessTimedOutException) {
            throw new RuntimeException('Proses memecah halaman PDF melebihi batas waktu.');
        } catch (ProcessFailedException) {
            $stderr = trim($process->getErrorOutput());
            throw new RuntimeException(
                'Gagal memecah berkas PDF ke gambar' . ($stderr !== '' ? ': ' . mb_substr($stderr, 0, 200) : '.')
            );
        }

        $files = glob($prefix . '-*.png') ?: [];
        natsort($files);
        $files = array_values($files);

        if (count($files) === 0) {
            throw new RuntimeException('PDF tidak menghasilkan halaman gambar yang dapat dibaca.');
        }

        if (count($files) > $maxPages) {
            foreach ($files as $f) {
                @unlink($f);
            }
            throw new RuntimeException(
                'Jumlah halaman PDF (' . count($files) . " halaman) melebihi batas maksimal {$maxPages} halaman per unggahan."
            );
        }

        return $files;
    }

    /**
     * Memanggil scripts/omr/baca_lembar.py via Symfony Process untuk membaca satu lembar gambar.
     *
     * @param  array<string, mixed>  $layoutArray
     * @return array<string, mixed>
     */
    public function bacaLembar(string $imageAbsolutePath, array $layoutArray, ?string $debugAbsolutePath = null): array
    {
        if (!is_file($imageAbsolutePath)) {
            return [
                'ok' => false,
                'kode' => 'E_GAMBAR_TIDAK_TERBACA',
                'pesan' => 'Berkas gambar lembar tidak ditemukan di penyimpanan.',
            ];
        }

        $python = $this->resolvePythonBinary();
        $scriptPath = (string) config('omr.script_path', base_path('scripts/omr/baca_lembar.py'));
        $configPath = (string) config('omr.config_path', base_path('scripts/omr/omr_config.json'));

        if (!is_file($scriptPath)) {
            throw new RuntimeException('Skrip pembaca OMR (scripts/omr/baca_lembar.py) tidak ditemukan.');
        }

        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'omr_' . bin2hex(random_bytes(8));
        File::ensureDirectoryExists($tempDir);

        $layoutPath = $tempDir . DIRECTORY_SEPARATOR . 'layout.json';
        $outputPath = $tempDir . DIRECTORY_SEPARATOR . 'hasil.json';

        try {
            File::put($layoutPath, json_encode($layoutArray, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));

            $command = [$python, $scriptPath, $imageAbsolutePath, $layoutPath, $outputPath];
            if ($debugAbsolutePath !== null) {
                File::ensureDirectoryExists(dirname($debugAbsolutePath));
                $command[] = $debugAbsolutePath;
            }
            if (is_file($configPath)) {
                $command[] = '--config';
                $command[] = $configPath;
            }

            $process = new Process($command);
            $process->setTimeout((int) config('omr.timeout', 120));

            try {
                $process->run();
            } catch (ProcessTimedOutException) {
                return [
                    'ok' => false,
                    'kode' => 'E_TIMEOUT',
                    'pesan' => 'Pembacaan lembar melebihi batas waktu. Coba unggah foto dengan ukuran lebih kecil.',
                ];
            }

            if (is_file($outputPath)) {
                $decoded = json_decode((string) File::get($outputPath), true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }

            $stderr = trim($process->getErrorOutput());
            if (str_contains($stderr, 'E_PRASYARAT') || str_contains($stderr, 'ModuleNotFoundError')) {
                throw new RuntimeException(
                    'Pustaka Python OMR (opencv-python-headless / numpy) belum terpasang. Jalankan: pip install -r scripts/omr/requirements.txt'
                );
            }

            if (!$process->isSuccessful()) {
                throw new RuntimeException(
                    'Skrip pembaca OMR gagal dijalankan' . ($stderr !== '' ? ': ' . mb_substr($stderr, 0, 200) : '.')
                );
            }

            return [
                'ok' => false,
                'kode' => 'E_TANPA_KELUARAN',
                'pesan' => 'Pembaca OMR tidak menghasilkan data keluaran yang valid.',
            ];
        } finally {
            File::deleteDirectory($tempDir);
        }
    }

    public function resolvePythonBinary(): string
    {
        $configured = config('omr.python_binary');
        if (is_string($configured) && trim($configured) !== '') {
            if ($this->isExecutableWorking(trim($configured), ['--version'])) {
                return trim($configured);
            }

            throw new RuntimeException(
                "Python yang diatur di OMR_PYTHON_BINARY ({$configured}) tidak dapat dijalankan. Periksa instalasi Python 3."
            );
        }

        $candidates = [
            'python3',
            'python',
            'C:\\laragon\\bin\\python\\python-3.13\\python.exe',
            'C:\\laragon\\bin\\python\\python-3.12\\python.exe',
            'C:\\laragon\\bin\\python\\python-3.11\\python.exe',
        ];

        $localApp = (string) getenv('LOCALAPPDATA');
        if ($localApp !== '') {
            foreach (glob($localApp . '\\Programs\\Python\\Python3*\\python.exe') ?: [] as $found) {
                $candidates[] = $found;
            }
        }
        foreach (glob('C:\\Program Files\\Python3*\\python.exe') ?: [] as $found) {
            $candidates[] = $found;
        }

        foreach ($candidates as $candidate) {
            if ($this->isExecutableWorking($candidate, ['--version'])) {
                return $candidate;
            }
        }

        throw new RuntimeException(
            'Python 3 belum terpasang atau tidak ditemukan di PATH. Pasang Python 3 beserta opencv-python-headless dan numpy, atau atur OMR_PYTHON_BINARY di .env.'
        );
    }

    public function resolvePopplerBinary(string $tool): ?string
    {
        $configured = config("omr.{$tool}_binary");
        if (is_string($configured) && trim($configured) !== '') {
            return $this->isExecutableWorking(trim($configured), ['-v']) ? trim($configured) : null;
        }

        $candidates = [$tool];
        if (PHP_OS_FAMILY === 'Windows') {
            $exe = $tool . '.exe';
            $localApp = (string) getenv('LOCALAPPDATA');
            if ($localApp !== '') {
                $candidates[] = $localApp . '\\Microsoft\\WinGet\\Links\\' . $exe;
                foreach (glob($localApp . '\\Microsoft\\WinGet\\Packages\\oschwartz10612.Poppler*\\*\\Library\\bin\\' . $exe) ?: [] as $found) {
                    $candidates[] = $found;
                }
            }
            $candidates[] = 'C:\\Program Files\\poppler\\Library\\bin\\' . $exe;
            $candidates[] = 'C:\\Program Files\\poppler\\bin\\' . $exe;
            $candidates[] = 'C:\\poppler\\Library\\bin\\' . $exe;
        } else {
            $candidates[] = '/usr/bin/' . $tool;
            $candidates[] = '/opt/homebrew/bin/' . $tool;
            $candidates[] = '/usr/local/bin/' . $tool;
        }

        foreach ($candidates as $candidate) {
            if ($this->isExecutableWorking($candidate, ['-v'])) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $args
     */
    private function isExecutableWorking(string $binary, array $args): bool
    {
        // Hindari stub WindowsApps yang tidak benar-benar terpasang
        if (stripos($binary, 'WindowsApps') !== false) {
            return false;
        }

        try {
            $process = new Process(array_merge([$binary], $args));
            $process->setTimeout(5);
            $process->run();

            if (!$process->isSuccessful()) {
                return false;
            }

            // Pastikan bukan stub kosong Windows Store
            $combined = trim($process->getOutput() . ' ' . $process->getErrorOutput());

            return $combined !== '';
        } catch (\Throwable) {
            return false;
        }
    }
}
