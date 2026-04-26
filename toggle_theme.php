<?php require_once 'config.php'; $_SESSION['theme']=getTheme()==='dark'?'light':'dark'; $r=$_GET['redirect']??'index.php'; if(str_contains($r,'://')){$r='index.php';} header("Location: $r"); exit;
