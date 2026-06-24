<?php
require_once __DIR__ . '/../lib/helpers.php';
start_session_once();
session_destroy();
header('Location: login.php');
exit;