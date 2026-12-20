<?php
require_once __DIR__ . '/../config/config.php';
require_role('prof');
csrf_verify();

include('../classes/Aplikimet.php');
$app = new Aplikimet();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if($id){
    $app->ndrysho_status($id, 'refuzuar');
}

header("Location: aplikimet_shoqeror.php");
exit;
