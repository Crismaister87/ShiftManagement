<?php
session_start();

	if(isset($_COOKIE["username"])){
		setcookie("username", "", time() - 1);
	}
	if(isset($_COOKIE["securestring"])){
		setcookie("securestring", "", time() - 1);
	}
	if(isset($_SESSION['userId'])){
		unset($_SESSION['userId']);
	}
	if(isset($_SESSION['userName'])){
		unset($_SESSION['userName']);
	}
	if(isset($_SESSION['name'])){
		unset($_SESSION['name']);
	}	
	if(isset($_SESSION['role'])){
		unset($_SESSION['role']);
	}
	if(isset($_SESSION['companyId'])){
		unset($_SESSION['companyId']);
	}
	if(isset($_SESSION['companyName'])){
		unset($_SESSION['companyName']);
	}
	if(isset($_SESSION['registered'])){
		unset($_SESSION['registered']);
	}
	
	header("Location: index.php");
	die;
?>