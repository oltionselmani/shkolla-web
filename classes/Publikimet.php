<?php
require_once __DIR__ . '/Database.php';

class Publikimet extends Database {

    /** Dosjet ku ruhen fotot. */
    const DIR_PUBLIKIMET = '/publikimet/publikim-backend/foto-publikimet/';
    const DIR_BIOGRAFITE = '/publikimet/publikim-backend/biografite/';


   public function krijo_publikimin($titulli, $njohuri, $fotot){
    $titulli = trim($titulli);
    $njohuri = trim($njohuri);
    $user_id = current_user_id();

    $fotonames = [null, null, null, null];

    $folder = APP_ROOT . self::DIR_PUBLIKIMET;
    $maxSize = 2 * 1024 * 1024; // 2MB

    for($i=0; $i<4; $i++){
        if(isset($fotot['name'][$i]) && isset($fotot['error'][$i]) && $fotot['error'][$i] == UPLOAD_ERR_OK){
            $file = [
                'name'     => $fotot['name'][$i],
                'type'     => $fotot['type'][$i],
                'tmp_name' => $fotot['tmp_name'][$i],
                'error'    => $fotot['error'][$i],
                'size'     => $fotot['size'][$i],
            ];
            [$name, $err] = save_uploaded_image($file, $folder, (string) $i, $maxSize);
            if ($name !== null) {
                $fotonames[$i] = $name;
            }
        }
    }

    $this->run(
        "INSERT INTO publikimet (user_id, titulli, njohuri, foto_1, foto_2, foto_3, foto_4) VALUES (?, ?, ?, ?, ?, ?, ?)",
        'issssss',
        [$user_id, $titulli, $njohuri, $fotonames[0], $fotonames[1], $fotonames[2], $fotonames[3]]
    );
    return true;
}

    // Fshi publikim
    public function fshiPublikimin($id) {
        $id = (int)$id;
    
        $row = $this->getById($id);
        if(!$row) return false;
    
        $folder = APP_ROOT . self::DIR_PUBLIKIMET;
        for($i=1; $i<=4; $i++){
            $foto = safe_filename($row['foto_'.$i] ?? null);
            if($foto && file_exists($folder.$foto)){
                unlink($folder.$foto);
            }
        }
    
        $this->run("DELETE FROM publikimet WHERE id = ?", 'i', [$id]);
        return true;
    }
    

    // pagination
    public function getAll($limit, $offset){
        $sql = "SELECT publikimet.*, users.emri, users.mbiemri
                FROM publikimet
                JOIN users ON publikimet.user_id = users.id
                ORDER BY publikimet.created_at DESC
                LIMIT ? OFFSET ?";
        return $this->run($sql, 'ii', [max(0, (int) $limit), max(0, (int) $offset)])->get_result();
    }

    // publikimet
    public function countAll(){
        return (int) $this->fetchOne("SELECT COUNT(*) as total FROM publikimet")['total'];
    }

    // Merr 1 publikim 
    public function getById($id){
        $sql = "SELECT publikimet.*, users.emri, users.mbiemri
                FROM publikimet
                JOIN users ON publikimet.user_id = users.id
                WHERE publikimet.id = ?";
        return $this->fetchOne($sql, 'i', [(int) $id]);
    }


    // Krijo biografin e profit
    public function krijo_biografine($emri, $mbiemri, $njohuri, $foto = null, $statusi = null){
        $this->run(
            "INSERT INTO biografite (emri, mbiemri, statusi, njohuri, foto) VALUES (?, ?, ?, ?, ?)",
            'sssss',
            [$emri, $mbiemri, $statusi, $njohuri, $foto]
        );
        return true;
    }


    // Merr te gjitha biografit
    public function getAllBiografite($limit=100, $offset=0){
        $sql = "SELECT * FROM biografite
                ORDER BY id DESC
                LIMIT ? OFFSET ?";
        return $this->run($sql, 'ii', [max(0, (int) $limit), max(0, (int) $offset)])->get_result();
    }

    // Merr biografin sipas ID
    public function getBiografiaById($id){
        return $this->fetchOne("SELECT * FROM biografite WHERE id = ?", 'i', [(int) $id]);
    }

    public function countBiografite() {
        return (int) $this->fetchOne("SELECT COUNT(*) as total FROM biografite")['total'];
    }


    // Fshi biografin
    public function fshiBiografia($id){
        $id = (int)$id;
        $row = $this->getBiografiaById($id);
        if(!$row) return false;

        // fshi foton
        $foto = safe_filename($row['foto'] ?? null);
        if($foto){
            $folder = APP_ROOT . self::DIR_BIOGRAFITE;
            if(file_exists($folder.$foto)){
                unlink($folder.$foto);
            }
        }

        $this->run("DELETE FROM biografite WHERE id = ?", 'i', [$id]);
        return true;
    }

    public function getLatestLajmet($limit = 3) {
        $sql = "SELECT p.*, u.emri, u.mbiemri 
                FROM publikimet p
                LEFT JOIN users u ON p.user_id = u.id
                ORDER BY p.created_at DESC 
                LIMIT ?";
        return $this->fetchAll($sql, 'i', [(int) $limit]);
    }

}
