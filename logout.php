<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

logoutUser();

// Start a fresh session just to show the logout confirmation message
session_start();
setFlash('success', 'You have been logged out successfully.');
redirect('login.php');