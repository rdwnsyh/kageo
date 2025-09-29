<?php
// app/Http/Middleware/CasAuthenticate.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;

class CasAuthenticate
{
    protected $auth;
    protected $cas;

    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
        $this->cas = app('cas');
    }

    public function handle($request, Closure $next)
    {
        try {
            // Bypass CAS authentication for API requests
            if ($request->is('api/*')) {
                return $next($request);
            }

            // Check if CAS authentication is required
            if (!$this->cas->checkAuthentication()) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response('Unauthorized.', 401);
                }

                Log::info('CAS Authentication required, redirecting to CAS server');
                return $this->cas->authenticate();
            }

            // Get CAS user data
            $casUser = $this->cas->user();
            $casAttributes = $this->cas->getAttributes();

            // Store in session
            Session::put('cas_user', $casUser);
            Session::put('cas_attributes', $casAttributes);

            // Create or update local user
            $user = $this->getOrCreateUser($casUser, $casAttributes);
            if ($user) {
                $this->auth->login($user);
            }

            return $next($request);
        } catch (\Exception $e) {
            Log::error('CAS Authentication Error: ' . $e->getMessage());
            return redirect()->route('login')
                ->with('error', 'SSO Authentication failed');
        }
    }

    protected function getOrCreateUser($casUser, $casAttributes)
    {
        try {
            // Find user by NIP or create new one
            $nip = $casAttributes['employeeNumber'] ?? null;

            $user = User::where('nip', $nip)
                ->orWhere('cas_username', $casUser)
                ->first();

            if (!$user) {
                $user = User::create([
                    'name' => $casAttributes['cn'] ?? $casUser,
                    'email' => $casAttributes['mail'] ?? "{$casUser}@esdm.go.id",
                    'nip' => $nip,
                    'cas_username' => $casUser,
                    'password' => bcrypt(Str::random(32))
                ]);
            }

            return $user;
        } catch (\Exception $e) {
            Log::error('Failed to process CAS user: ' . $e->getMessage());
            return null;
        }
    }
}
