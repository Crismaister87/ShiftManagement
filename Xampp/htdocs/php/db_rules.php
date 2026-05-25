<?php

session_start();
date_default_timezone_set("Europe/Bucharest");

function ValidateRule($connection, $rule, &$validationString) {
	switch ($rule) {
		case 0:
			$data = json_decode(file_get_contents('php://input'), true);
			$currentDate = new DateTime($data['startDate']);
			$endDateTime = new DateTime($data['endDate']);
			try{
				while ($currentDate <= $endDateTime) {
					$statement = $connection->prepare("SELECT CONCAT(first_name, ' ', father_initial, ' ', last_name) as full_name
														FROM user
														INNER JOIN holiday
														ON user.id_idx=holiday.user_id_foreign
														WHERE holiday.company_id_foreign='".$_SESSION['companyId']."'
														AND holiday.user_id_foreign != '".$_SESSION['userId']."'
														AND '".$currentDate->format('Y-m-d')."' >= holiday.start_date
														AND '".$currentDate->format('Y-m-d')."' <= holiday.end_date
														AND status != 'Rejected'");
					$statement->execute();

					$result = $statement->get_result();
					$statement->close();

					if($result && mysqli_num_rows($result)){
						$validationString .= $currentDate->format('d-m-Y').": ";
						
						$isFirst = true;
						while($querryResultRow = mysqli_fetch_array($result)){
							if(!$isFirst){
								$validationString .= ", ";
							}
							$validationString .= $querryResultRow["full_name"];
							$isFirst = false;
						}

						$validationString .= "\n";
						mysqli_free_result($result);
					}
					$currentDate->modify('+1 day');
				}
			} catch (mysqli_sql_exception $e) {
				return false;
			}
			return true;

		case 1:
			$data = json_decode(file_get_contents('php://input'), true);
			$currentDate = new DateTime($data['startDate']);
			$endDateTime = new DateTime($data['endDate']);
			try{
				while ($currentDate <= $endDateTime) {
					$statement = $connection->prepare("SELECT CONCAT(first_name, ' ', father_initial, ' ', last_name) as full_name
														FROM user
														INNER JOIN holiday
														ON user.id_idx=holiday.user_id_foreign
														WHERE holiday.company_id_foreign='".$_SESSION['companyId']."'
														AND holiday.user_id_foreign != '".$data['userId']."'
														AND '".$currentDate->format('Y-m-d')."' >= holiday.start_date
														AND '".$currentDate->format('Y-m-d')."' <= holiday.end_date
														AND status != 'Rejected'");
					$statement->execute();

					$result = $statement->get_result();
					$statement->close();

					if($result && mysqli_num_rows($result)){
						$validationString .= $currentDate->format('d-m-Y').": ";
						
						$isFirst = true;
						while($querryResultRow = mysqli_fetch_array($result)){
							if(!$isFirst){
								$validationString .= ", ";
							}
							$validationString .= $querryResultRow["full_name"];
							$isFirst = false;
						}

						$validationString .= "\n";
						mysqli_free_result($result);
					}
					$currentDate->modify('+1 day');
				}
			} catch (mysqli_sql_exception $e) {
				return false;
			}
			return true;

		default:
			return null;
	}
}

// Rule Handling
include("db_connect.php");

$rules = explode(',', $_GET['rules']);
$validationString = "";

foreach ($rules as $rule) {
    if(!ValidateRule($dbConnection, $rule, $validationString)) {
		http_response_code(400); // BAD REQUEST
		echo $validationString;
		mysqli_close($dbConnection);
		exit(0);
	}
}
http_response_code(200);
echo $validationString;
mysqli_close($dbConnection);

?>