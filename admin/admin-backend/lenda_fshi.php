<?php
require_once __DIR__ . '/../../config/config.php';
require_role('admin');
csrf_verify();

include('../../classes/Nxenesi.php');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if(!$id){
    echo "ID e lëndës mungon!";
    exit;
}

$nx = new Nxenesi();
$nx->fshi_lenden($id);

?>
