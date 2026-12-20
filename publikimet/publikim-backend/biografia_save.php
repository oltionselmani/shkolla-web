<?php
require_once("../../classes/Publikimet.php");
include('../publikimet-header.php');

$error_text = [];

if($_SERVER['REQUEST_METHOD'] == 'POST') {

    // EMRI
    if(isset($_POST['emri']) && !empty(trim($_POST['emri']))) {
        $emri = htmlspecialchars(strip_tags(trim($_POST['emri'])));
        if(strlen($emri) < 2){
            $error_text[] = "Emri duhet të ketë të paktën 2 karaktere.";
        }
    } else {
        $error_text[] = "Ju lutemi plotësoni emrin.";
    }

    // MBIEMRI
    if(isset($_POST['mbiemri']) && !empty(trim($_POST['mbiemri']))) {
        $mbiemri = htmlspecialchars(strip_tags(trim($_POST['mbiemri'])));
        if(strlen($mbiemri) < 2){
            $error_text[] = "Mbiemri duhet të ketë të paktën 2 karaktere.";
        }
    } else {
        $error_text[] = "Ju lutemi plotësoni mbiemrin.";
    }

    // STATUSI
    if(isset($_POST['statusi']) && !empty(trim($_POST['statusi']))){
        $statusi = htmlspecialchars(strip_tags(trim($_POST['statusi'])));
    } else {
        $statusi = null; 
    }
    
    


    // NJOHURI
    if(isset($_POST['njohuri']) && !empty(trim($_POST['njohuri']))) {
        $njohuri = htmlspecialchars(strip_tags(trim($_POST['njohuri'])));
        if(strlen($njohuri) < 5){
            $error_text[] = "Njohuria është shumë e shkurtër.";
        }
    } else {
        $error_text[] = "Ju lutemi plotësoni njohurinë.";
    }

    // FOTO (opsionale). Lloji i skedarit kontrollohet në server, emri jepet i rastësishëm.
    $foto = $_FILES['foto'] ?? null;
    $maxSize = 2*1024*1024;
    $fotoName = null;

    if(count($error_text) === 0 && $foto && isset($foto['error']) && $foto['error'] !== UPLOAD_ERR_NO_FILE){
        [$fotoName, $err] = save_uploaded_image($foto, APP_ROOT . Publikimet::DIR_BIOGRAFITE, 'bio', $maxSize);
        if($err){
            $error_text[] = "Foto: " . $err;
        }
    }


    if(count($error_text) > 0){
        foreach($error_text as $err){
            echo "<p class='alert alert-danger'>$err</p>";
        }
        echo "<a href='../biografi-publish.php' class='btn btn-outline-danger'>Kthehu tek forma</a>";
        exit;
    }


    $publikim = new Publikimet();
    $result = $publikim->krijo_biografine($emri, $mbiemri, $njohuri, $fotoName, $statusi);

    if($result){
       echo "<script>alert('Biografia u ruajt me sukses!');</script>";
       echo "<script>window.location.href = '../biografite.php';</script>";
    } else {
        echo "<p class='alert alert-danger'>Gabim gjatë ruajtjes së biografisë.</p>";
    }
}
?>