<?php
require_once '../database/db.php';
session_destroy();
header("Location: ../index.php");
exit();
?>