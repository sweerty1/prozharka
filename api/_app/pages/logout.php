<?php
// Выход клиента или сотрудника.
if (isset($_GET['staff'])) { clear_cookie('pz_staff'); redirect('staff-login'); }
clear_cookie('pz_client');
redirect('');
