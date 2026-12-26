<?php
/** Messagerie (Front Office). Variables : $user, $csrfToken, $conversations, $ouverte, $errors, $old, $flash. */
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Mes messages';
$active = 'messages';
$q = '';
$extraCss = ['assets/messages.css'];
require __DIR__ . '/partials/front_top.php';
$admin = false;
$base = 'index.php?action=messages';
require __DIR__ . '/partials/messagerie.php';
require __DIR__ . '/partials/front_bottom.php';
