<?php

require_once __DIR__ . '/Database.php';

class Drejtimet extends Database {

    // Drejtimet

     public function save_drejtimi($drejtimi){
        $this->run("INSERT INTO drejtimet (drejtimi) VALUES (?)", 's', [$drejtimi]);
        header('Location: ../admin-frontend/drejtim_shto_form.php');
    }

    public function index_drejtimi(){
        return $this->fetchAll("SELECT * FROM drejtimet");
    }

}
