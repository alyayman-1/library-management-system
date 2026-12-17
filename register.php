<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/controllers/AuthController.php';

(new AuthController())->register();
