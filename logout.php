<?php
// ACTION: Log out | Who: everyone logged in | Feature: log out
require_once __DIR__ . '/includes/init.php';

// Keep prototype accounts available until this session expires.
unset($_SESSION['user']);
session_regenerate_id(true);
header('Location: login.php');
exit;
