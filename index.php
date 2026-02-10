<?php
require_once 'config.php';

if (isLoggedIn()) {
    if (getUserRole() === 'admin' || getUserRole() === 'staff') {
        redirect('admin/dashboard.php');
    }
    redirect('resident/dashboard.php');
}

redirect('login.php');
