<?php
/** Messagerie (Back Office). Variables : $user, $csrfToken, $conversations, $ouverte, $destinataires, $q, $errors, $old, $flash. */
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Messagerie (Back Office)';
$active = 'messages';
$extraCss = ['assets/messages.css'];
require __DIR__ . '/partials/admin_top.php';
$admin = true;
$base = 'index.php?action=admin_messages';
require __DIR__ . '/partials/messagerie.php';
require __DIR__ . '/partials/admin_bottom.php';
