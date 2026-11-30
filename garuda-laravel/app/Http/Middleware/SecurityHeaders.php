<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // CSP: browser hanya boleh memuat script, CSS, dan gambar dari situs ini sendiri.
        // Script inline (termasuk yang disisipkan lewat XSS) tidak akan dijalankan.
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self'",
            "img-src 'self' data:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));

        // halaman tidak boleh ditampilkan di dalam iframe situs lain (anti clickjacking)
        $response->headers->set('X-Frame-Options', 'DENY');

        // browser tidak boleh menebak-nebak tipe file (MIME sniffing)
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // alamat lengkap halaman tidak dibocorkan ke situs lain lewat header Referer
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // aplikasi tidak butuh kamera, mikrofon, dan lokasi
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // sembunyikan versi PHP yang dikirim di header X-Powered-By
        header_remove('X-Powered-By');

        return $response;
    }
}
