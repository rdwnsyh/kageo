<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceBasePath
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Set base path untuk subdirectory deployment
        $basePath = env('APP_BASE_PATH', '/kageo');
        
        if ($basePath && $basePath !== '/' && config('app.env') === 'production') {
            // Tambahkan base path ke URL generator
            $request->server->set('SCRIPT_NAME', $basePath . '/index.php');
            
            // Set base URL jika belum diset
            if (!app()->runningInConsole()) {
                $url = rtrim(config('app.url'), '/') . $basePath;
                \Illuminate\Support\Facades\URL::forceRootUrl($url);
            }
        }

        return $next($request);
    }
}