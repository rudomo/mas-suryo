<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /** Read-only: name and email are synced from Kisara (Keycloak) on every login. */
    public function edit(): Response
    {
        return Inertia::render('settings/Profile');
    }
}
