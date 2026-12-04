<?php
// api/logout.php
require_once 'config.php';

session_unset();
session_destroy();

sendJson(['success' => true, 'message' => 'Logged out successfully']);
?>