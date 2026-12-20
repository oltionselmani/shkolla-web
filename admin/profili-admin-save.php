<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');
require_once __DIR__ . '/../classes/ProfiliSave.php';

ruaj_profilin('profili-admin.php', false);
