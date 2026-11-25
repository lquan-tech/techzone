<?php

namespace App\Services;

use RuntimeException;

/**
 * Tải ảnh từ URL công khai với các chốt an toàn:
 * - chỉ http/https
 * - chặn địa chỉ nội bộ (SSRF)
 * - giới hạn 10MB, timeout 20s, tối đa 3 redirect
 */
class RemoteImageFetcher
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    private const TIMEOUT = 20;

    private const MAX_REDIRECTS = 3;

    /**
     * @param  array<int, string>  $headers
     * @return array{path: string, url: string}
     */
    public function fetch(string $url, array $headers = []): array
    {
        $current = trim($url);

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $this->assertAllowed($current);

            [$body, $contentType, $location, $status] = $this->request($current, $headers);

            if ($status >= 300 && $status < 400 && $location) {
                $current = $this->absoluteUrl($current, $location);

                continue;
            }

            if ($status !== 200) {
                throw new RuntimeException("Máy chủ trả về HTTP {$status}");
            }

            $mime = strtolower(trim(explode(';', $contentType)[0]));
            if ($mime !== '' && ! str_starts_with($mime, 'image/') && $mime !== 'application/octet-stream') {
                throw new RuntimeException("URL không phải ảnh (Content-Type: {$contentType})");
            }

            $temp = tempnam(sys_get_temp_dir(), 'ttc_img_');

            if ($temp === false || file_put_contents($temp, $body) === false) {
                throw new RuntimeException('Không ghi được file tạm.');
            }

            return ['path' => $temp, 'url' => $current];
        }

        throw new RuntimeException('Quá số lần chuyển hướng cho phép.');
    }

    private function assertAllowed(string $url): void
    {
        $parts = parse_url($url);

        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            throw new RuntimeException('Chỉ hỗ trợ URL http/https.');
        }

        $host = $parts['host'] ?? '';

        if ($host === '') {
            throw new RuntimeException('URL thiếu host.');
        }

        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw new RuntimeException("Không phân giải được host: {$host}");
        }

        $public = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($public === false) {
            throw new RuntimeException('Chặn truy cập địa chỉ nội bộ (SSRF).');
        }
    }

    /**
     * @param  array<int, string>  $headers
     * @return array{0: string, 1: string, 2: ?string, 3: int}
     */
    private function request(string $url, array $headers = []): array
    {
        $ch = curl_init();
        $body = '';
        $location = null;
        $contentType = '';

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($ch, $header) use (&$contentType, &$location) {
                if (stripos($header, 'content-type:') === 0) {
                    $contentType = trim(substr($header, strlen('content-type:')));
                }
                if (stripos($header, 'location:') === 0) {
                    $location = trim(substr($header, strlen('location:')));
                }

                return strlen($header);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                    return 0;
                }

                $body .= $chunk;

                return strlen($chunk);
            },
        ]);

        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error !== '' && $body === '') {
            throw new RuntimeException('Lỗi tải ảnh: '.$error);
        }

        if ($status === 0) {
            throw new RuntimeException('Không nhận được phản hồi từ máy chủ.');
        }

        return [$body, $contentType, $location, $status];
    }

    private function absoluteUrl(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $root = $scheme.'://'.$host.$port;

        if (str_starts_with($location, '//')) {
            return $scheme.':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $root.$location;
        }

        $path = $parts['path'] ?? '/';
        $directory = rtrim(dirname($path), '/');

        return $root.$directory.'/'.$location;
    }
}
