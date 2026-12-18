<?php
/**
 * API Fonnte — pengirim notifikasi WhatsApp.
 * Menyediakan fungsi kirimWA($nomor, $pesan).
 * Kegagalan WA TIDAK boleh membuat aplikasi crash: semua error dicatat ke logs/fonnte.log.
 */

require_once __DIR__ . '/../config/config.php';

if (!function_exists('log_wa')) {
    /** Catat aktivitas/error WA ke log. */
    function log_wa(string $pesan): void
    {
        $dir = __DIR__ . '/../logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(
            $dir . '/fonnte.log',
            '[' . date('Y-m-d H:i:s') . '] ' . $pesan . PHP_EOL,
            FILE_APPEND
        );
    }
}

if (!function_exists('kirimWA')) {
    /**
     * Kirim pesan WhatsApp via API Fonnte (POST https://api.fonnte.com/send).
     *
     * @param string $nomor Nomor tujuan format 628xx.
     * @param string $pesan Isi pesan.
     * @return array{success:bool, response:string} hasil request.
     */
    function kirimWA(string $nomor, string $pesan): array
    {
        $hasil = ['success' => false, 'response' => ''];

        $nomor = preg_replace('/\D+/', '', trim($nomor));
        if ($nomor === '') {
            log_wa('GAGAL: nomor tujuan kosong.');
            $hasil['response'] = 'Nomor tujuan kosong.';
            return $hasil;
        }

        $token = defined('FONNTE_TOKEN') ? trim(FONNTE_TOKEN) : '';
        if ($token === '' || strpos($token, 'ISI_TOKEN') !== false) {
            log_wa('GAGAL: token Fonnte belum diisi di config/config.php.');
            $hasil['response'] = 'Token Fonnte belum dikonfigurasi.';
            return $hasil;
        }

        if (!function_exists('curl_init')) {
            log_wa('GAGAL: ext-curl tidak aktif di PHP.');
            $hasil['response'] = 'Ekstensi curl tidak tersedia.';
            return $hasil;
        }

        try {
            $ch = curl_init('https://api.fonnte.com/send');
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_HTTPHEADER     => ['Authorization: ' . $token],
                CURLOPT_POSTFIELDS     => http_build_query([
                    'target'   => $nomor,
                    'message'  => $pesan,
                ]),
            ]);

            $response = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($response === false) {
                log_wa("GAGAL ke {$nomor}: cURL error - {$curlError}");
                $hasil['response'] = 'Koneksi ke Fonnte gagal: ' . $curlError;
                return $hasil;
            }

            $data = json_decode($response, true);
            $ok = is_array($data) && !empty($data['status']);

            log_wa(sprintf(
                '%s | HTTP %d | %s | %s',
                $nomor,
                $httpCode,
                $ok ? 'BERHASIL' : 'GAGAL',
                $response
            ));

            $hasil['success'] = $ok;
            $hasil['response'] = $response;
            return $hasil;
        } catch (Throwable $e) {
            // Jangan pernah crash aplikasi karena kegagalan WA.
            log_wa('GAGAL (exception): ' . $e->getMessage());
            $hasil['response'] = 'Terjadi kesalahan saat mengirim pesan.';
            return $hasil;
        }
    }
}
