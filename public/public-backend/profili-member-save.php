<?php
require_once __DIR__ . '/../../config/config.php';
require_role('member');
require_once __DIR__ . '/../../classes/ProfiliSave.php';

ruaj_profilin('../public-frontend/profili-member.php', true);
