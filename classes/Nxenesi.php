<?php

require_once __DIR__ . '/Database.php';

class Nxenesi extends Database {

    // Lista e Nxenesve
    public function index() {
        return $this->fetchAll("SELECT * FROM nxenesit");
    }

    // Find
    public function find($id) {
        return $this->fetchOne("SELECT * FROM nxenesit WHERE id = ? LIMIT 1", 'i', [(int) $id]);
    }

    /** A është ky nxënës fëmija i këtij prindi? */
    public function eshte_femija_i_prindit($nxenesi_id, $prind_id): bool {
        $row = $this->fetchOne(
            "SELECT id FROM nxenesit WHERE id = ? AND prind_id = ? LIMIT 1",
            'ii',
            [(int) $nxenesi_id, (int) $prind_id]
        );
        return $row !== null;
    }

    /** A është ky nxënës në klasën ku profesori është kujdestar? */
    public function eshte_ne_klasen_e_profit($nxenesi_id, $prof_id): bool {
        $row = $this->fetchOne(
            "SELECT n.id
             FROM nxenesit n
             JOIN users u ON u.id = ? AND u.roli = 'prof'
             WHERE n.id = ? AND u.kujdestar_klasa IS NOT NULL AND u.kujdestar_klasa <> '' AND n.klasa = u.kujdestar_klasa
             LIMIT 1",
            'ii',
            [(int) $prof_id, (int) $nxenesi_id]
        );
        return $row !== null;
    }

    // Search
    public function kerko_nxenesin() {

        $search = isset($_POST['search']) ? (string) $_POST['search'] : '';
    
        if ($search != '') {

            $like = '%' . $search . '%';
            $sql = "
                SELECT 
                    n.*,
                    d.drejtimi,
                    CONCAT(p.emri,' ',p.mbiemri) AS prindi
                FROM nxenesit n
                LEFT JOIN drejtimet d ON n.drejtim_id = d.id
                LEFT JOIN users p ON n.prind_id = p.id
                WHERE 
                    n.emri LIKE ? 
                    OR n.mbiemri LIKE ?
                    OR d.drejtimi LIKE ?
                    OR p.emri LIKE ?
                    OR p.mbiemri LIKE ?
            ";
            return $this->fetchAll($sql, 'sssss', [$like, $like, $like, $like, $like]);
    
        }

        $sql = "
            SELECT 
                n.*,
                d.drejtimi,
                CONCAT(p.emri,' ',p.mbiemri) AS prindi
            FROM nxenesit n
            LEFT JOIN drejtimet d ON n.drejtim_id = d.id
            LEFT JOIN users p ON n.prind_id = p.id
            ORDER BY n.created_at ASC
        ";
        return $this->fetchAll($sql);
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

    public function index_nxenes_join() {

        $sql = "
            SELECT 
                n.id,
                n.emri,
                n.mbiemri,
                n.klasa,
                d.drejtimi,
                CONCAT(u.emri, ' ', u.mbiemri) AS prindi
            FROM nxenesit n
            LEFT JOIN drejtimet d ON n.drejtim_id = d.id
            LEFT JOIN users u ON n.prind_id = u.id
            ORDER BY n.created_at DESC
        ";
        return $this->fetchAll($sql);
    }

    // Editimi i Nxenesit
    public function perditeso_nxenesin($id,$emri,$mbiemri,$klasa,$drejtimi_id){

       $this->run(
           "UPDATE nxenesit SET emri = ?, mbiemri = ?, klasa = ?, drejtim_id = ? WHERE id = ? LIMIT 1",
           'sssii',
           [$emri, $mbiemri, $klasa, (int) $drejtimi_id, (int) $id]
       );
    
       echo "<script>alert('Nxenesi u ruajt me sukses!'); window.location.href='../admin-frontend/nxenesit.php';</script>";
       exit;
    }


    // Merr nxenesin per edit
    public function edit_index($id) {
    
        $sql = "
            SELECT 
                n.*, 
                CONCAT(p.emri,' ',p.mbiemri) AS prindi, 
                d.drejtimi 
            FROM nxenesit n
            LEFT JOIN users p ON n.prind_id = p.id
            LEFT JOIN drejtimet d ON n.drejtim_id = d.id
            WHERE n.id = ? 
            LIMIT 1
        ";
        return $this->fetchOne($sql, 'i', [(int) $id]);
    }

    // Fshirja e Nxenesve
    public function fshi_nxenesin($id) {

        $id = (int) $id;
        // Notat e nxënësit fshihen bashkë me të
        $this->run("DELETE FROM notat WHERE nxenesi_id = ?", 'i', [$id]);
        $this->run("DELETE FROM nxenesit WHERE id = ?", 'i', [$id]);
    
         echo "<script>alert('Nxenesi u fshie me sukses!'); window.location.href='../admin-frontend/nxenesit.php';</script>";

    }






    // Lendet

     public function save_lenda($lenda){
        $this->run("INSERT INTO lendet (lenda) VALUES (?)", 's', [$lenda]);
        echo "<script>alert('Lënda u ruajt me sukses!'); window.location.href='../admin-frontend/lenda_shto_form.php';</script>";
    }

    public function index_lenda(){
        return $this->fetchAll("SELECT * FROM lendet");
    }

    public function update_lenda($id, $lenda){
        $this->run("UPDATE lendet SET lenda = ? WHERE id = ?", 'si', [$lenda, (int) $id]);
        echo "<script>window.location.href='../admin-frontend/lendet.php';</script>";
    }


    public function fshi_lenden($id){
        $id = (int) $id;
        $this->run("DELETE FROM notat WHERE lenda_id = ?", 'i', [$id]);
        $this->run("DELETE FROM lendet WHERE id = ?", 'i', [$id]);

        header('Location: ../admin-frontend/lendet.php');
    }



    //Drejtimet

    public function index_drejtimi(){
        return $this->fetchAll("SELECT * FROM drejtimet");
    }

    public function nxenesit_sipas_drejtimi_dhe_klase($drejtim_id, $klasa) {
    
        $sql = "
            SELECT 
                n.id,
                n.emri,
                n.mbiemri,
                n.klasa,
                d.drejtimi,
                CONCAT(u.emri, ' ', u.mbiemri) AS prindi,
                u.telefoni AS telefoni
            FROM nxenesit n
            LEFT JOIN drejtimet d ON n.drejtim_id = d.id
            LEFT JOIN users u ON n.prind_id = u.id
            WHERE n.drejtim_id = ? AND n.klasa LIKE ?
            ORDER BY n.emri ASC
        ";
        $like = addcslashes((string) $klasa, '%_\\') . '%';
        return $this->fetchAll($sql, 'is', [(int) $drejtim_id, $like]);
    }
    

    // Femijet e prindit
    public function nxenesit_e_prindit($prind_id) {
    
        $sql = "
            SELECT 
                n.id,
                n.emri,
                n.mbiemri,
                n.klasa,
                d.drejtimi
            FROM nxenesit n
            LEFT JOIN drejtimet d ON n.drejtim_id = d.id
            WHERE n.prind_id = ?
            ORDER BY n.emri ASC
        ";
        return $this->fetchAll($sql, 'i', [(int) $prind_id]);
    }

    public function nxenesit_e_prind($prind_id) {

        $sql = "
            SELECT 
                n.id,
                n.emri,
                n.mbiemri,
                n.klasa,
                d.drejtimi,
                k.emri AS kujdestar_emri,
                k.mbiemri AS kujdestar_mbiemri
            FROM nxenesit n
            LEFT JOIN drejtimet d ON n.drejtim_id = d.id
            LEFT JOIN users k 
                ON n.klasa = k.kujdestar_klasa AND k.roli = 'prof'
            WHERE n.prind_id = ?
            ORDER BY n.emri ASC
        ";
        return $this->fetchAll($sql, 'i', [(int) $prind_id]);
    }

    
    public function nxenesit_sipas_klase_prof($klasa) {
        $sql = "
            SELECT n.id, n.emri, n.mbiemri, n.klasa,
                   CONCAT(u.emri,' ',u.mbiemri) AS prindi,
                   u.telefoni
            FROM nxenesit n
            LEFT JOIN users u ON n.prind_id = u.id
            WHERE n.klasa = ?
            ORDER BY n.emri ASC
        ";
        return $this->fetchAll($sql, 's', [(string) $klasa]);
    }
    
    public function kerko_nxenesin_klase($klasa, $search){
        $sql = "
            SELECT n.id, n.emri, n.mbiemri, n.klasa,
                   CONCAT(u.emri,' ',u.mbiemri) AS prindi,
                   u.telefoni
            FROM nxenesit n
            LEFT JOIN users u ON n.prind_id = u.id
            WHERE n.klasa = ?
              AND (n.emri LIKE ? OR n.mbiemri LIKE ?)
            ORDER BY n.emri ASC
        ";
        $like = '%' . $search . '%';
        return $this->fetchAll($sql, 'sss', [(string) $klasa, $like, $like]);
    }



// NOTAT


    public function getNotatNxenesi($nxenesi_id) {
        $sql = "SELECT n.*, l.lenda 
                FROM notat n 
                JOIN lendet l ON n.lenda_id = l.id 
                WHERE n.nxenesi_id = ?
                ORDER BY l.lenda ASC";
        return $this->fetchAll($sql, 'i', [(int) $nxenesi_id]);
    }


    public function saveNota($nxenesi_id, $lenda_id, $gj1_p1, $gj1_p2, $gj2_p1, $gj2_p2) {
        $res = $this->run("SELECT id FROM notat WHERE nxenesi_id=? AND lenda_id=?", 'ii', [$nxenesi_id, $lenda_id])->get_result();

        if($res->num_rows > 0){
            // UPDATE
            $nota = $res->fetch_assoc();
            return $this->run(
                "UPDATE notat SET gj1_p1=?, gj1_p2=?, gj2_p1=?, gj2_p2=? WHERE id=?",
                'iiiii',
                [$gj1_p1, $gj1_p2, $gj2_p1, $gj2_p2, $nota['id']]
            ) instanceof mysqli_stmt;
        } else {
            // SHTO TE REJA
            return $this->run(
                "INSERT INTO notat (nxenesi_id, lenda_id, gj1_p1, gj1_p2, gj2_p1, gj2_p2) VALUES (?,?,?,?,?,?)",
                'iiiiii',
                [$nxenesi_id, $lenda_id, $gj1_p1, $gj1_p2, $gj2_p1, $gj2_p2]
            ) instanceof mysqli_stmt;
        }
    }

}
