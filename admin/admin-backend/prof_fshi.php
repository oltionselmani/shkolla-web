<?php
require_once __DIR__ . '/../../config/config.php';
require_role('admin');
csrf_verify();

include('../../classes/User.php');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if(!$id){
    echo "ID e profesorit mungon!";
    exit;
}

$user = new User();
$user->deleteProf($id);
?>
