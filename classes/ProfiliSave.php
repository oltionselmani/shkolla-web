<?php
/**
 * Logjika e përbashkët për ruajtjen e profilit (foto, email, fjalëkalim)
 * për të gjitha rolet: admin, prof, prind, member.
 */

require_once __DIR__ . '/User.php';

function ruaj_profilin(string $redirect, bool $lejoEmail = true): void
{
    $userObj = new User();
    $userId  = current_user_id();

    $uploadDir = APP_ROOT . '/public/public-backend/uploads/profili/';

    $go = function (string $query) use ($redirect) {
        header('Location: ' . $redirect . '?' . $query);
        exit;
    };

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $go('error=foto');
    }

    // ================== FOTO ==================
    if (isset($_POST['ndrysho_foto']) && isset($_FILES['foto'])) {

        [$fotoName, $err] = save_uploaded_image($_FILES['foto'], $uploadDir, 'profil', 3 * 1024 * 1024);

        if ($fotoName !== null) {
            $userObj->updateFoto($userId, $fotoName, $uploadDir);
            $_SESSION['user_foto'] = $fotoName;
            $go('success=foto');
        }
        $go('error=foto');
    }

    // ================== EMAIL ==================
    if ($lejoEmail && isset($_POST['ndrysho_email'])) {

        $email = trim((string) ($_POST['email'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $go('error=email_invalid');
        }
        if ($userObj->emailExists($email, $userId)) {
            $go('error=email_exists');
        }

        $userObj->updateEmail($userId, $email);
        $_SESSION['user_email'] = $email;
        $go('success=email');
    }

    // ================== PASSWORD ==================
    if (isset($_POST['ndrysho_password'])) {

        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['confirm_password'] ?? '');

        if ($password !== '' && strlen($password) >= 8 && hash_equals($password, $confirm)) {
            $userObj->updatePassword($userId, $password);
            $go('success=password');
        }
        $go('error=password');
    }

    $go('error=foto');
}
