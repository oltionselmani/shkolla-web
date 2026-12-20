<?php
require_once __DIR__ . '/../config/config.php';
require_role('publisher');
require_once("../classes/Publikimet.php");

if($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    die("Akses i palejuar!");
}
csrf_verify();

$id = (int)$_POST['id'];
$publikim = new Publikimet();


if($publikim->fshiBiografia($id)){
    $_SESSION['success'] = "Biografia u fshi me sukses!";
} else {
    $_SESSION['error'] = "Gabim gjatë fshirjes së biografisë!";
}

header("Location: lista-biografive.php");
exit;
?>
