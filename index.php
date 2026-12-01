<?php
require_once 'funcoes.php';

if (estaLogado()) {
    header('Location: inicio.php');
} else {
    header('Location: login.php');
}
exit;