<?php

require_once __DIR__ . '/Database.php';

class User extends Database {



    public function signup($emri, $mbiemri, $telefoni, $email, $password) {

    try {

        $this->run(
            "INSERT INTO users (emri, mbiemri, telefoni, email, password) VALUES (?, ?, ?, ?, ?)",
            'sssss',
            [$emri, $mbiemri, $telefoni, $email, $password]
        );

        echo "<script>
                alert('Llogaria u krijua me sukses!');
                window.location.href = 'login_form.php';
              </script>";
        exit;

    } catch (mysqli_sql_exception $e) {

        // Duplicate email
        if ($e->getCode() == 1062) {
            echo "<script>
                    alert('Ky email është përdorur më herët. Ju lutem përdorni një email tjetër.');
                    window.history.back();
                  </script>";
            exit;
        }

        // Error tjeter
        error_log('Signup error: ' . $e->getMessage());
        echo "<script>
                alert('Ndodhi një gabim gjatë regjistrimit. Provo përsëri.');
                window.history.back();
              </script>";
        exit;
    }
}



    public function login($email,$password) {

        $user = $this->fetchOne("SELECT * FROM users WHERE email = ? LIMIT 1", 's', [$email]);

        // Llogaritë e vjetra u regjistruan me fjalëkalimin të kaluar nga
        // trim(strip_tags(htmlspecialchars(...))). E kontrollojmë edhe atë formë që të mos bllokohen.
        $legacy = trim(strip_tags(htmlspecialchars($password)));

        if($user && (password_verify($password, $user['password']) || password_verify($legacy, $user['password']))) {

                app_session_start();
                // ID e re e sesionit pas login-it (mbrojtje nga session fixation)
                session_regenerate_id(true);

                // Pastro rolet e mëparshme
                foreach (APP_ROLE_FLAGS as $flag) {
                    unset($_SESSION[$flag]);
                }

                // Session
                $_SESSION['user_id']   = (int) $user['id'];
                $_SESSION['user_name'] = $user['emri'];
                $_SESSION['user_foto'] = $user['foto'];
                $_SESSION['roli']      = $user['roli'];

                // Rolet
                if($user['roli'] == 'member') {
                    $_SESSION['is_member'] = true;
                    header('Location: ../index.php');
                    exit;
                }

                if($user['roli'] == 'admin') {
                    $_SESSION['is_admin'] = true;
                    header('Location: ../admin/admin-dashboard.php');
                    exit;
                }

                if($user['roli'] == 'prof') {
                    $_SESSION['is_prof'] = true;
                    $_SESSION['kujdestar_klasa'] = $user['kujdestar_klasa'];
                    header('Location: ../prof/prof-dashboard.php');
                    exit;
                }

                if($user['roli'] == 'prind') {
                    $_SESSION['is_prind'] = true;
                    header('Location: ../prind/prind-dashboard.php');
                    exit;
                }

                if($user['roli'] == 'publisher') {
                    $_SESSION['is_publisher'] = true;
                    header('Location: ../publikimet/publikim-dashboard.php');
                    exit;
                }

                // Rol i panjohur
                header('Location: ../index.php');
                exit;

        } else {
            echo "<script>alert('Email ose Password nuk jane valide!');</script>";
            echo "<script>window.location.href = 'login_form.php'</script>";
        }
    }


    public function index_drejtimi(){
        return $this->fetchAll("SELECT * FROM drejtimet");
    }


    public function logout() {
        app_session_start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: ../index.php');
    }



     public function merrKlasatELira() {
        $sql = "
            SELECT DISTINCT n.klasa
            FROM nxenesit n
            WHERE n.klasa NOT IN (
                SELECT kujdestar_klasa 
                FROM users 
                WHERE roli = 'prof' 
                AND kujdestar_klasa IS NOT NULL
            )
            ORDER BY n.klasa ASC
        ";
        return $this->fetchAll($sql);
    }


    public function merrKlasatELiraMeAktuale($prof_id) {
        $sql = "
            SELECT DISTINCT n.klasa
            FROM nxenesit n
            WHERE n.klasa NOT IN (
                SELECT kujdestar_klasa 
                FROM users 
                WHERE roli = 'prof' 
                AND kujdestar_klasa IS NOT NULL
                AND id != ?
            )
            ORDER BY n.klasa ASC
        ";
        return $this->fetchAll($sql, 'i', [(int) $prof_id]);
    }


    public function profet() {
        $sql = "
            SELECT id, emri, mbiemri, email, telefoni, kujdestar_klasa
            FROM users
            WHERE roli='prof'
            ORDER BY emri ASC
        ";
        return $this->fetchAll($sql);
    }


    public function caktoKujdestarin($prof_id, $klasa) {

        $prof_id = (int) $prof_id;

        $res = $this->run(
            "SELECT id FROM users WHERE roli='prof' AND kujdestar_klasa = ? AND id != ?",
            'si',
            [$klasa, $prof_id]
        )->get_result();

        if($res->num_rows > 0) {
            return false; 
        }

        $this->run("UPDATE users SET kujdestar_klasa = ? WHERE id = ? AND roli = 'prof'", 'si', [$klasa, $prof_id]);
        return true;
    }

    public function find($id) {
        return $this->fetchOne("SELECT * FROM users WHERE id = ? LIMIT 1", 'i', [(int) $id]);
    }


    public function indexProfa() {
        return $this->fetchAll("SELECT * FROM users WHERE roli='prof' ORDER BY emri ASC");
    }

    public function kerkoProfa($search) {
        $like = '%' . $search . '%';
        $sql = "SELECT * FROM users 
                WHERE roli='prof' 
                AND (emri LIKE ? OR mbiemri LIKE ? OR email LIKE ?)
                ORDER BY emri ASC";
        return $this->fetchAll($sql, 'sss', [$like, $like, $like]);
    }





    // Update prof
    public function updateProf($id, $emri, $mbiemri, $email, $telefoni) {

        try {
            $this->run(
                "UPDATE users SET emri = ?, mbiemri = ?, email = ?, telefoni = ? WHERE id = ? AND roli = 'prof'",
                'ssssi',
                [$emri, $mbiemri, $email, $telefoni, (int) $id]
            );
            echo "<script>
                    alert('Prof u përditësua me sukses!');
                    window.location.href = '".BASE_URL."admin/admin-frontend/profet.php';
                  </script>";
        } catch (mysqli_sql_exception $e) {
            error_log('updateProf: ' . $e->getMessage());
            echo $e->getCode() == 1062
                ? "Gabim: ky email përdoret nga një llogari tjetër."
                : "Gabim gjatë përditësimit.";
        }
    }
    
    // Delete prof
    public function deleteProf($id) {
        try {
            $this->run("DELETE FROM users WHERE id = ? AND roli = 'prof'", 'i', [(int) $id]);
            header('Location: ../admin-frontend/profet.php');
        } catch (mysqli_sql_exception $e) {
            error_log('deleteProf: ' . $e->getMessage());
            echo "Gabim gjatë fshirjes.";
        }
    }


    public function shtoProf($emri, $mbiemri, $telefoni, $email, $password){

        $check = $this->run("SELECT id FROM users WHERE email = ?", 's', [$email])->get_result();
        if($check->num_rows > 0){
            return false; 
        }

        $this->run(
            "INSERT INTO users (emri, mbiemri, telefoni, email, password, roli) VALUES (?, ?, ?, ?, ?, 'prof')",
            'sssss',
            [$emri, $mbiemri, $telefoni, $email, $password]
        );
        return true;
    }


    public function gjej_prindin_sipas_email($email){

        $row = $this->fetchOne("SELECT * FROM users WHERE email = ? AND roli = 'prind' LIMIT 1", 's', [$email]);
        return $row ?: false;
    }



    // Shto Nxenesit
    public function shto_nxenesin(string $emri,string $mbiemri,string $klasa, $drejtimi_id,$prind_id) {

        $this->run(
            "INSERT INTO nxenesit (emri, mbiemri, klasa, drejtim_id, prind_id) VALUES (?, ?, ?, ?, ?)",
            'sssii',
            [$emri, $mbiemri, $klasa, (int) $drejtimi_id, (int) $prind_id]
        );

         echo "<script>alert('Nxënësi u ruajt me sukses!'); window.location.href='nxenesi_shto_form.php';</script>";

    }

    public function shto_nxenesin_admin(string $emri,string $mbiemri,string $klasa, $drejtimi_id) {

        $this->run(
            "INSERT INTO nxenesit (emri, mbiemri, klasa, drejtim_id) VALUES (?, ?, ?, ?)",
            'sssi',
            [$emri, $mbiemri, $klasa, (int) $drejtimi_id]
        );

         echo "<script>alert('Nxënësi u ruajt me sukses!'); window.location.href='nxenesi_shto_form.php';</script>";

    }



    public function getUserById($id) {
        return $this->fetchOne("SELECT * FROM users WHERE id = ? LIMIT 1", 'i', [(int) $id]);
    }

    /**
     * Ndryshon foton e profilit. $uploadDir është dosja ku ruhen fotot e profilit
     * (përdoret për të fshirë foton e vjetër).
     */
    public function updateFoto($id, $foto, $uploadDir = null) {

        $id = (int) $id;
        $user = $this->fetchOne("SELECT foto FROM users WHERE id = ? LIMIT 1", 'i', [$id]);
        $oldFoto = safe_filename($user['foto'] ?? null);

        if($oldFoto && $oldFoto != 'default-profile.png') {

            $dir = $uploadDir ?? (APP_ROOT . '/public/public-backend/uploads/profili/');
            $oldPath = rtrim($dir, '/') . '/' . $oldFoto;

            if(file_exists($oldPath)) {
                unlink($oldPath); 
            }
        }

        // Update databazen me foton e re
        $this->run("UPDATE users SET foto = ? WHERE id = ?", 'si', [$foto, $id]);
        return true;
    }

    public function updateEmail($id, $email) {
        $this->run("UPDATE users SET email = ? WHERE id = ?", 'si', [$email, (int) $id]);
        return true;
    }

   public function emailExists($email, $currentUserId) {
        $res = $this->run("SELECT id FROM users WHERE email = ? AND id != ?", 'si', [$email, (int) $currentUserId])->get_result();
        return $res->num_rows > 0;
    }
    


    
    public function updatePassword($id, $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->run("UPDATE users SET password = ? WHERE id = ?", 'si', [$hash, (int) $id]);
        return true;
    }

}
