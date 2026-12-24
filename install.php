<?php
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
exit('Installateur désactivé pour des raisons de sécurité. Importez database/airfly.sql puis database/production_upgrade.sql via phpMyAdmin.');
