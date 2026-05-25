<?php

function validate_login()
{
	if(!isset($_SESSION['userId']) || !isset($_SESSION['userName']) || !isset($_SESSION['name']) || !isset($_SESSION['role']))
	{
		header("Location: https://hr.origocoffee.ro/index.php");
		die;
	}
}

function validate_role($roleID)
{
	if(!($_SESSION['role'] >= $roleID))
	{
		header("Location: https://hr.origocoffee.ro/homepage.php");
		die;
	}
}

function validate_connection($dbConnection)
{
	if(isset($_SESSION['userId']) && isset($_SESSION['userName']) && isset($_SESSION['name']) && isset($_SESSION['role']))
	{
		$userName = $_SESSION['userName'];
		$result = get_user_data($dbConnection, $userName);
		
		if($result && mysqli_num_rows($result) > 0)
		{
			$userData = mysqli_fetch_assoc($result);
			if($_SESSION['userId'] === $userData['id_idx'] && $_SESSION['role'] === $userData['role'] && $_SESSION['name'] === $userData['first_name']." ".$userData['last_name'])
			{
				header("Location: https://hr.origocoffee.ro/homepage.php");
				die;
			}
		}
	}
}

function validate_cookie_data($dbConnection)
{
	if(isset($_COOKIE['securestring']) && isset($_COOKIE['username']))
	{
		$userName = $_COOKIE['username'];
		$result = get_user_data($dbConnection, $userName);
		
		if($result && mysqli_num_rows($result) > 0)
		{
			$userData = mysqli_fetch_assoc($result);
			if($_COOKIE['securestring'] === $userData['secure_string'])
			{			
				$_SESSION['userId'] = $userData['id_idx'];
				$_SESSION['userName'] = $userName;
				$_SESSION['name'] = $userData['first_name']." ".$userData['last_name'];
				$_SESSION['role'] = $userData['role'];
				$_SESSION['companyId'] = $userData['companyId'];
				$_SESSION['companyName'] = $userData['companyName'];
				if($userData['endpoint_token']!==null){
					$_SESSION['registered'] = "true";
				}
				header("Location: homepage.php");
				die;
			}
		}
	}
}

// !!!!! SQL QUERRYES !!!!!

function get_user_data($dbConnection, $userName)
{
	$query = "SELECT user.id_idx, user.password, user.secure_string, user.first_name, user.last_name, 
              user.role, user.active, user.company_id_foreign as companyId, company.name as companyName, notification.endpoint_token
              FROM user 
              LEFT JOIN company ON user.company_id_foreign=company.id_idx 
              LEFT JOIN notification ON user.id_idx=notification.user_id_foreign
              WHERE user.username = ?";
	
	$stmt = $dbConnection->prepare($query);
    $stmt->bind_param("s", $userName);
    $stmt->execute();
    return $stmt->get_result();
}

function set_secure_string($dbConnection, $userId, $secureString)
{
	$query = "UPDATE user SET secure_string = '$secureString' WHERE id_idx = '$userId';";
	mysqli_query($dbConnection, $query);
}

?>