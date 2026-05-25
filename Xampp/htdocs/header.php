<!DOCTYPE html>
<html>
<head>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<style>

.sidenav {
	height: 100%;
	width: 10%;
	position: fixed;
	z-index: 1;
	top: 0;
	left: 0;
	background-color: #14110E;
	overflow-x: hidden;
	padding-top: 20px;
}

.main {
	margin-left: 10%; /* Same as the width of the sidenav */
	font-size: 14px; /* Increased text to enable scrolling */
	padding: 0px 10px;
}

.sidenav h1 {
	padding: 6px 8px 6px 10px;
	text-decoration: none;
	font-size: 14px;
	color: #86945e;
	display: block;
}

.sidenav a {
	padding: 6px 8px 6px 16px;
	text-decoration: none;
	font-size: 12px;
	color: #c3d4a5;
	display: block;
}

.sidenav a:hover {
	color: #6e8641;
}

.topnav {
	visibility: hidden;
	display: none;
}


@media screen and (max-width: 991.98px) {
.sidenav {
	visibility: hidden;
	display: none;
}

.main {
	margin-left: 0;
}

.topnav {
	margin: auto;
	overflow: hidden;
	background-color: #14110E;
	position: relative;
	color: white;
	visibility: visible;
	display: block;
}

.topnav #myLinks {
	display: none;
}

.topnav p {
	color: #c3d4a5;
	padding-left: 10px;
	text-decoration: none;
	font-size: 16px;
	display: block;
	height: 16px;
}

.topnav a {
	color: #c3d4a5;
	padding: 14px 13px;
	text-decoration: none;
	font-size: 14px;
	display: block;
	text-align: center;
	height: 14px;
}

.topnav a.icon {
	background: #14110E;
	display: block;
	position: absolute;
	right: 0;
	top: 0;
}

.topnav a:hover {
  background-color: #1B1713;
  color: #6e8641;
}
}


</style>

</head>

<body>

<div class="topnav">
<?php
	echo '<p id="headerUserName"> '.$_SESSION['userName'].' - '.$_SESSION['companyName'].'</p>';
	echo '<div id="myLinks"><a href="homepage.php">Homepage</a>';
	
	$roleId = $_SESSION['role'];
	if($roleId >= 3)
	{
		echo '<a href="company_management.php">Companies</a>';
	}

	if($roleId >= 2)
	{
		echo '<a href="location_management.php">Locations</a>
		<a href="role_management.php">Roles</a>
		<a href="user_management.php">Users</a>
		<a href="work_hours.php">Work Hours</a>';
	}
  
  if($roleId >= 1)
  {
	echo '<a href="schedule.php">Schedule</a>
		<a href="holiday_approval.php">Holiday Approval</a>
		<a href="meetings.php">Meetings</a>
		<a href="report.php">Report</a>';
  }

	echo '<a href="personal_data.php">Personal Data</a>
	<a href="check_in_out.php">Check-In/Out</a>
	<a href="calendar.php">Calendar</a>
	<a href="holiday_request.php">Holiday Request</a>
	<a href="logout.php">Logout</a></div>
	<a href="javascript:void(0);" class="icon" onclick="myFunction()">
		<i class="fa fa-bars"></i>
	</a>';
?>
</div>

<div class="sidenav">

<?php
	echo '<h1 id="headerUserName">'.$_SESSION['userName'].'</h1>
	<h1 id="headerCompanyName">'.$_SESSION['companyName'].'</h1></br>
	<a href="homepage.php">Homepage</a></br>';
	
	$roleId = $_SESSION['role'];
	if($roleId >= 3)
	{
		echo '<h1>Super</h1>
		<a href="company_management.php">Companies</a>
		</br>';
	}

	if($roleId >= 2)
	{
		echo '<h1>Admin</h1>
		<a href="location_management.php">Locations</a>
		<a href="role_management.php">Roles</a>
		<a href="user_management.php">Users</a>
		<a href="work_hours.php">Work Hours</a>
		</br>';
	}
  
  if($roleId >= 1)
  {
	echo '<h1>Manager</h1>
		<a href="schedule.php">Schedule</a>
		<a href="holiday_approval.php">Holiday Approval</a>
		<a href="meetings.php">Meetings</a>
		<a href="report.php">Report</a>
		</br>';
  }
?>
	<h1>User</h1>
	<a href="personal_data.php">Personal Data</a>
	<a href="check_in_out.php">Check-In/Out</a>
	<a href="calendar.php">Calendar</a>
	<a href="holiday_request.php">Holiday Request</a>
	</br><a href="logout.php">Logout</a>  
</div>

<script>
function myFunction() {
  var x = document.getElementById("myLinks");
  if (x.style.display === "block") {
    x.style.display = "none";
  } else {
    x.style.display = "block";
  }
}
</script>

</body>
</html>