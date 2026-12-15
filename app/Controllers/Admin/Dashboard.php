<?php

namespace App\Controllers\Admin;

/** Placeholder until Phase 6 builds the dashboard (KPIs, recent enquiries, follow-ups). */
class Dashboard extends AdminController
{
    public function index()
    {
        return $this->render('dashboard', [], 'Dashboard');
    }
}
