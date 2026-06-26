<?php
session_start();
session_destroy();
header('Location: /agua/index.php');
exit;
