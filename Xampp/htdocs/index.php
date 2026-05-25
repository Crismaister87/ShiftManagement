<?php
session_start();
	$_SESSION;

	include("php/db_connect.php");
	include("php/core.php");
	
	validate_connection($dbConnection);
	validate_cookie_data($dbConnection);
	
	if($_SERVER['REQUEST_METHOD'] == "POST")
	{
		$userName = $_POST['username'];
		$plainPassword = $_POST['password'];
		$encryptedPassword = hash('sha256', $plainPassword);
		
		if(!empty($userName) && !empty($encryptedPassword))
		{		
			$result = get_user_data($dbConnection, $userName);
			
			if($result && mysqli_num_rows($result) > 0)
			{
				$userData = mysqli_fetch_assoc($result);
				if($encryptedPassword === $userData['password'] && $userData['active'] == "true")
				{
					if(isset($_POST['remember']))
					{
						$secureString = hash("sha256", mt_rand());
						setcookie ("username",$userName,time()+2678400);			// 1 month
						setcookie ("securestring",$secureString,time()+2678400);	// 1 month
						
						set_secure_string($dbConnection,$userData['id_idx'], $secureString);
					}
					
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
				else
			    {
				    echo "Invalid username/password";
			    }
			}
			else
			{
				echo "Invalid username/password";
			}
		}
		else
		{
			echo "Please introduce a valid username/password.";
		}
	}
?>

<!DOCTYPE html>
<html>

<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="css/style.css">
</head>

<body>
<div class="main">
	<div class="form">
		<form method="post">
			<label for="username">Username:</label><br>
			<input type="text" name="username" value="" class="input"><br>
  
			<label for="password">Password:</label><br>
			<input type="password" name="password" value="" class="input"><br><br>
  
			<input type="checkbox" id="remember" name="remember" value="remember">
			<label for="remember">Remember Me</label><br>
  
			<input type="submit" value="Login" class="button">
		</form>
	</div>
</div>
</body>
</html>