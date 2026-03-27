<?php
/**
 * Logout Page
 * Church Digital Library System
 */

require_once 'includes/db.php';
require_once 'includes/auth.php';

// Logout user
logoutUser();

// Redirect to home
header('Location: index.php');
exit;
