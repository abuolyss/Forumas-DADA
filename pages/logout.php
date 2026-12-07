<?php
/* Atsijungimo forma (Paskyros lange) → Prisijungimo valdiklis */
require_once __DIR__ . '/../app/bootstrap.php';
if (!isPost()) redirect('../index.php');
verifyCsrf();
(new PrisijungimoValdiklis())->atsijungti();
flash('Sėkmingai atsijungėte.');
redirect('login.php');
