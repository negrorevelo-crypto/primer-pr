<?php
// La administración nueva está en /admin/. Esta página vieja solo redirige.
header('Location: /admin/', true, 301);
exit;
