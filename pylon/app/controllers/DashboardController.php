<?php
declare(strict_types=1);

class DashboardController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireLogin();
        $total = count(AccessControl::alunosPermitidos($user));
        $this->view('dashboard/index', ['total' => $total]);
    }
}
