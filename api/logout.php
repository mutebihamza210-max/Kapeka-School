<?php
// api/logout.php
require_once __DIR__ . '/config.php';
requirePost();

session_unset();
session_destroy();

sendJson(['success' => true, 'message' => 'Logged out successfully']);
?>