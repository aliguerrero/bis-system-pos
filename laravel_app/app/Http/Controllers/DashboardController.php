<?php

namespace App\Http\Controllers;

use App\Support\UserAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly UserAccessService $userAccess
    ) {
    }

    public function __invoke(): View|RedirectResponse
    {
        $roleNames = $this->userAccess->resolveRoleNamesForUser(auth()->user());
        if (!$this->userAccess->hasAdministrativeAccess($roleNames)) {
            return redirect()->to($this->userAccess->resolveLandingUrl($roleNames));
        }

        return view('dashboard');
    }
}
