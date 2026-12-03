<?php
/**
 * AuthController - Giao diện Đăng nhập, Đăng ký & Chuyển nhanh vai trò KidCare.
 */
class AuthController
{
    public function index()
    {
        $this->login();
    }

    public function login()
    {
        renderView('auth/login', [
            'pageTitle' => 'Đăng nhập & Đăng ký Hệ thống KidCare',
            'staffAccounts' => ClinicService::getStaff(),
            'customerAccounts' => ClinicService::getCustomers(),
            'settings' => ClinicService::getSettings(),
        ]);
    }
}
