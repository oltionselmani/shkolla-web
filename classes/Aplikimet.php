<?php

// Kredencialet e email-it NUK ruhen më këtu. Vendosini në config/config.local.php
// (MAIL_USER, MAIL_PASS) ose si variabla mjedisi. Shih config/config.example.php.

require_once __DIR__ . '/Database.php';

class Aplikimet extends Database {

    /** Statuset e lejuara të një aplikimi. */
    const STATUSET = ['ne pritje', 'aprovuar', 'refuzuar'];

    // Lista e Nxenesve
    public function index() {
        return $this->fetchAll("SELECT * FROM aplikimet");
    }

    public function find($id) {
        return $this->fetchOne("SELECT * FROM aplikimet WHERE id = ? LIMIT 1", 'i', [(int) $id]);
    }

    // Ruaj Aplikimin e Nxenesit
    public function ruaj_aplikimet( $emri, $mbiemri, $email, $drejtimi_id,$qertifikata_name,$deftesa_name) {

        $this->run(
            "INSERT INTO aplikimet (emri, mbiemri, email, drejtim_id, qertifikata_lindjes, deftesa) VALUES (?, ?, ?, ?, ?, ?)",
            'sssiss',
            [$emri, $mbiemri, $email, (int) $drejtimi_id, $qertifikata_name, $deftesa_name]
        );

        echo "<script>
              alert('Aplikimi u krye me sukses!');
              window.location.href = " . json_encode(BASE_URL . 'index.php') . ";
            </script>";
        exit;

    }

    
    public function aplikimet_sipas_drejtimi($drejtim_id)
    {
        $sql = "
            SELECT 
                a.id,
                a.emri,
                a.mbiemri,
                d.drejtimi,
                a.status,
                a.qertifikata_lindjes,
                a.deftesa,
                a.created_at
            FROM aplikimet a
            INNER JOIN drejtimet d ON a.drejtim_id = d.id
            WHERE a.drejtim_id = ?
            ORDER BY a.created_at DESC
        ";
        return $this->run($sql, 'i', [(int) $drejtim_id])->get_result();
    }


    public function ndrysho_status($id, $status){

        if (!in_array($status, self::STATUSET, true)) {
            return;
        }

        // Merr aplikimin
        $aplikimi = $this->find($id);
        if(!$aplikimi) return;
    
        // Ndrysho status
        $this->run("UPDATE aplikimet SET status = ? WHERE id = ?", 'si', [$status, (int) $id]);
    
        // Dergo email
        $to = $aplikimi['email'];
        $subject = "Rezultati i Aplikimit - Kuvendi Lezhes";
    
        if($status == 'aprovuar'){
            $message = "Pershendetje {$aplikimi['emri']},
    
        Ju njoftojme se aplikimi juaj eshte APROVUAR.
        
        Ju lutem paraqituni ne shkolle per procedurat e regjistrimit.
        
        Faleminderit,
        Kuvendi Lezhes";
            } else {
                $message = "Pershendetje {$aplikimi['emri']},
        
        Ju njoftojme se aplikimi juaj eshte REFUZUAR.
        
        Per me shume informata kontaktoni shkollen.
        
        Faleminderit,
        Kuvendi Lezhes";
            }

            $this->dergo_email($to, $subject, $message);
    }

    /**
     * Dërgon email përmes SMTP (PHPMailer). Nëse MAIL_USER/MAIL_PASS nuk janë vendosur,
     * email-i nuk dërgohet (p.sh. në versionin demo) dhe statusi ruhet gjithsesi.
     */
    private function dergo_email($to, $subject, $message): bool
    {
        $user = (string) app_config('MAIL_USER', '');
        $pass = (string) app_config('MAIL_PASS', '');

        if ($user === '' || $pass === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
        require_once __DIR__ . '/PHPMailer/src/SMTP.php';
        require_once __DIR__ . '/PHPMailer/src/Exception.php';
        
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        try {
        
            $mail->isSMTP();
            $mail->Host = (string) app_config('MAIL_HOST', 'smtp.gmail.com');
            $mail->SMTPAuth = true;
            $mail->Username = $user;
            $mail->Password = $pass;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) app_config('MAIL_PORT', 587);
            $mail->CharSet = 'UTF-8';
        
            $mail->setFrom($user, (string) app_config('MAIL_FROM_NAME', 'Kuvendi Lezhes'));
            $mail->addAddress($to);
        
            $mail->Subject = $subject;
            $mail->Body    = $message;
        
            return $mail->send();
        
        } catch (Exception $e) {
            error_log("Email error: " . $mail->ErrorInfo);
            return false;
        }
    }




    public function aplikimet_sipas_drejtimi_dhe_status($drejtim_id, $status)
        {
            $sql = "
                SELECT 
                    a.id,
                    a.emri,
                    a.mbiemri,
                    a.email,
                    d.drejtimi,
                    a.status,
                    a.qertifikata_lindjes,
                    a.deftesa,
                    a.created_at
                FROM aplikimet a
                INNER JOIN drejtimet d ON a.drejtim_id = d.id
                WHERE a.drejtim_id = ?
                AND a.status = ?
                ORDER BY a.created_at DESC
            ";
            return $this->run($sql, 'is', [(int) $drejtim_id, (string) $status])->get_result();
        }




    public function kerko_aplikimin_sipas_drejtimi_dhe_status($drejtim_id, $status, $search = '') {
        if ($search === '' && isset($_POST['search'])) {
            $search = (string) $_POST['search'];
        }

        $sql = "
            SELECT * 
            FROM aplikimet
            WHERE drejtim_id = ?
              AND status = ?
        ";
        $types = 'is';
        $params = [(int) $drejtim_id, (string) $status];
    
        if ($search != '') {
            $sql .= " AND (emri LIKE ? OR mbiemri LIKE ?)";
            $like = '%' . $search . '%';
            $types .= 'ss';
            $params[] = $like;
            $params[] = $like;
        }
    
        $sql .= " ORDER BY created_at ASC";

        return $this->fetchAll($sql, $types, $params);
    }

}
