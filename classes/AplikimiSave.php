<?php
/**
 * Logjika e përbashkët e formës së aplikimit (faqja publike dhe faqja e prindit).
 * Validon fushat, ruan dokumentet në mënyrë të sigurt dhe regjistron aplikimin.
 */

require_once __DIR__ . '/Aplikimet.php';

/** Dosja ku ruhen dokumentet e aplikimeve (qasja direkte bllokohet me .htaccess). */
const APLIKIMI_UPLOAD_DIR = APP_ROOT . '/public/public-backend/uploads/';

function ruaj_aplikimin_nga_forma(string $formUrl): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $error_text = [];

    // Emri
    $emri = htmlspecialchars(strip_tags(trim((string) ($_POST['emri'] ?? ''))));
    if ($emri === '') {
        $error_text[] = "Ju lutemi plotësoni fushën e emrit.";
    } elseif (mb_strlen($emri) < 3) {
        $error_text[] = 'Emri i nxenesit duhet të ketë së paku 3 karaktere.';
    } else {
        if (!headers_sent()) {
            setcookie('emri', $emri, ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        }
    }

    // Mbiemri
    $mbiemri = htmlspecialchars(strip_tags(trim((string) ($_POST['mbiemri'] ?? ''))));
    if ($mbiemri === '') {
        $error_text[] = "Ju lutemi plotësoni fushën e mbiemrit.";
    } elseif (mb_strlen($mbiemri) < 3) {
        $error_text[] = 'Mbiemri i nxenesit duhet të ketë së paku 3 karaktere.';
    } else {
        if (!headers_sent()) {
            setcookie('mbiemri', $mbiemri, ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        }
    }

    // Email
    $email = trim((string) ($_POST['email'] ?? ''));
    if ($email === '') {
        $error_text[] = "Ju lutemi te plotesoni fushen e email-it!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_text[] = "Ju lutemi te shenoni nje email valide!";
    }

    // Drejtimi
    $drejtimi_id = filter_var($_POST['drejtimi_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$drejtimi_id) {
        $error_text[] = "Ju lutemi zgjidhni drejtimin.";
    }

    // Dokumentet: kontrollohen që të jenë ngarkuar para se të ruhen
    if (!isset($_FILES['qertifikata_lindjes']) || $_FILES['qertifikata_lindjes']['error'] === UPLOAD_ERR_NO_FILE) {
        $error_text[] = "Ju lutemi ngarkoni qertifikatën e lindjes.";
    }
    if (!isset($_FILES['deftesa']) || $_FILES['deftesa']['error'] === UPLOAD_ERR_NO_FILE) {
        $error_text[] = "Ju lutemi ngarkoni deftesën.";
    }

    $qertifikata_name = null;
    $deftesa_name = null;

    if (count($error_text) === 0) {
        [$qertifikata_name, $err] = save_uploaded_image($_FILES['qertifikata_lindjes'], APLIKIMI_UPLOAD_DIR, 'qertifikata');
        if ($err) {
            $error_text[] = "Qertifikata e lindjes: " . $err;
        }
        [$deftesa_name, $err] = save_uploaded_image($_FILES['deftesa'], APLIKIMI_UPLOAD_DIR, 'deftesa');
        if ($err) {
            $error_text[] = "Deftesa: " . $err;
        }
    }

    if (count($error_text) > 0) {

        // Mos lër skedarë jetimë nëse njëri u ruajt dhe tjetri jo
        foreach ([$qertifikata_name, $deftesa_name] as $f) {
            if ($f && is_file(APLIKIMI_UPLOAD_DIR . $f)) {
                unlink(APLIKIMI_UPLOAD_DIR . $f);
            }
        }

        foreach ($error_text as $error_message) {
            echo "<p class='alert alert-danger text-danger'>" . e($error_message) . "</p>";
        }

        echo "<a href='" . e($formUrl) . "' class='btn btn-lg btn-outline-danger'>Kthehu te forma</a>";
        return;
    }

    $aplikimi = new Aplikimet();
    $aplikimi->ruaj_aplikimet($emri, $mbiemri, $email, $drejtimi_id, $qertifikata_name, $deftesa_name);
}
