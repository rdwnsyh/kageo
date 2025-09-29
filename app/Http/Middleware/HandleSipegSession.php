<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Api\SipegController;
use Symfony\Component\HttpFoundation\Response;

class HandleSipegSession
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Cek apakah ada data pegawai di session
        $pegawaiData = Session::get('pegawai_data'); // Konsisten dengan 'pegawai_data'

        if ($pegawaiData) {
            // Jika ada, log atau lakukan sesuatu (misalnya, refresh data jika perlu)
            Log::info('Pegawai data found in session', ['nip' => $pegawaiData['nip'] ?? 'unknown']);
        } else {
            // Jika tidak ada, bisa redirect atau set default
            Log::warning('No pegawai data in session');
        }

        if (Auth::check() && !session()->has('sipeg_data') && auth()->user()->nip) {
            // Refresh SIPEG data if missing from session
            app(SipegController::class)->getPegawaiByNip(auth()->user()->nip);
        }

        return $next($request);
    }
}
