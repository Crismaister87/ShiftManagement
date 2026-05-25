<?php
include 'operations.php';

session_start();
date_default_timezone_set("Europe/Bucharest");
$querryDebugMode = false;

class DBOperation {
	public $Query;
	public $Types;
	public $Params = array();

	public function __construct($query, $types, ...$params){
		$this->Query = $query;
		$this->Types = $types;
		$this->Params = $params;
	}

	public function execute($statement) {
        if (mysqli_stmt_prepare($statement, $this->Query)) {
			if(!empty($this->Types) && !empty($this->Params)){
				mysqli_stmt_bind_param($statement, $this->Types, ...$this->Params);
			}
			
			if(!mysqli_stmt_execute($statement)){
				throw new Exception('Failed to execute statement: ' . mysqli_stmt_error($statement));
			}
            
        } else {
            // Handle prepare error
            throw new Exception('Failed to prepare statement: ' . mysqli_error($statement));
        }
    }
}

// Factory for DB requests - build new Request Handler here based on $operation id
function GetDBOperation($connection, $operation, array &$queryData, &$error) {
	$enumOperation = UpdateOperations::tryFrom($operation);
	if ($enumOperation === null) {
		$error = "Invalid operation ID: " . $operation;
		return false;
	}

	switch ($enumOperation) {
	case UpdateOperations::CreateCompany:
		$queryData[] = new DBOperation(
			"INSERT INTO company (name) 
			VALUES (?)", 
			"s", 
			$_POST['newCompanyName']);
		return true;
	case UpdateOperations::CreateLocation:
		$queryData[] = new DBOperation(
			"INSERT INTO location (name, address, lunch_dur_minutes, company_id_foreign)
			VALUES (?, ?, ?, '".$_SESSION['companyId']."')", 
			"ssi", 
			$_POST['locationName'], $_POST['locationAdress'], $_POST['lunchBreakDuration']);
		return true;
	case UpdateOperations::CreateRole:
		$isActive = isset($_POST['activeRole']) ? "true" : "false";
		$queryData[] = new DBOperation(
			"INSERT INTO role (name, color, note, active, company_id_foreign)
			VALUES (?,?,?,?,'".$_SESSION['companyId']."')", 
			"ssss", 
			$_POST['roleName'], $_POST['roleColor'], $_POST['roleNote'], $isActive);
		return true;
	case UpdateOperations::CreateUser:
		$isActive = isset($_POST['activeUser']) ? "true" : "false";
		$plainPassword = $_POST['password'];
		$encryptedPassword = hash('sha256', $plainPassword);
		$queryData[] = new DBOperation(
			"INSERT INTO user (username, role, password, first_name,
			last_name, father_initial, national_id_unique, company_id_foreign,
			contract_start_date, contract_end_date, workhours, active)
			VALUES (?,?,?,?,?,?,?,?,?,?,?,?)", 
			"sisssssissis", 
			$_POST['userName'], $_POST['role'], $encryptedPassword, $_POST['firstName'], $_POST['lastName'], $_POST['fatherInitial'],
			$_POST['nationalId'], $_SESSION['companyId'], $_POST['contractStart'], $_POST['contractEnd'], $_POST['workTime'], $isActive);
		return true;
	case UpdateOperations::CreateWorkingHours:
		$queryData[] = new DBOperation(
			"INSERT INTO workhours (year, `00`, `01`, `02`, `03`, `04`, `05`, `06`, 
			`07`, `08`, `09`, `10`, `11`, company_id_foreign)
			VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'".$_SESSION['companyId']."')", 
			"iiiiiiiiiiiii", 
			$_POST['selectedYear'], $_POST['00'], $_POST['01'], $_POST['02'], $_POST['03'], $_POST['04'], $_POST['05'],
			$_POST['06'],$_POST['07'], $_POST['08'], $_POST['09'], $_POST['10'], $_POST['11']);
		return true;
	case UpdateOperations::CreateMeeting:
		$queryData[] = new DBOperation(
			"INSERT INTO meeting (meeting_date, duration_minutes, company_id_foreign)
			VALUES (?,?,'".$_SESSION['companyId']."')", 
			"si", 
			$_POST['meetingDate'], $_POST['meetingDuration']);
		$queryData[] = new DBOperation(
			"SET @meeting_id = LAST_INSERT_ID()", 
			"", 
			[]);

		foreach ($_POST['userSelect'] as $userID) {
			$queryData[] = new DBOperation(
			"INSERT INTO user_meeting (user_id_external, meeting_id_external, month_string)
			VALUES ('$userID',@meeting_id,?)", 
			"s", 
			$_POST['monthString']);
		}
		return true;
	case UpdateOperations::CreateHolidayReq:
		$result = mysqli_query($connection, "SELECT id_idx,start_date, end_date 
											FROM holiday
											WHERE '".$_POST['endDate']."' >= start_date
											AND '".$_POST['startDate']."' <= end_date
											AND user_id_foreign='".$_SESSION['userId']."'");
		if($result && mysqli_num_rows($result)){
			$error = "Holiday entry already exists between the selected dates!";
			return false;
		}
		$queryData[] = new DBOperation(
			"INSERT INTO holiday (user_id_foreign, start_date, end_date, holiday_type, status, company_id_foreign)
			VALUES ('".$_SESSION['userId']."',?,?,?,'Pending','".$_SESSION['companyId']."')", 
			"sss", 
			$_POST['startDate'], $_POST['endDate'], $_POST['holidayType']);
		return true;
	case UpdateOperations::CreateShift:
		$queryData[] = new DBOperation(
			"INSERT INTO shift (start_time, end_time, role_id_foreign, lunch_break_duration, note,
			user_id_foreign, month_string, month_day, ckin_time, ckout_time, location_id_foreign, company_id_foreign, memo)
			VALUES (?,?,?,?,'',?,?,?,?,?,?,'".$_SESSION['companyId']."',?)", 
			"ssiiiiissis", 
			$_POST['startTime'],$_POST['endTime'],$_POST['roleSelector'],$_POST['lunchBreakDuration'],$_POST['userID'],
			$_POST['monthString'],$_POST['selectedDay'],$_POST['checkInTime'],$_POST['checkOutTime'],$_POST['locationID'],$_POST['shiftMemo']);
		return true;
	case UpdateOperations::SelectWorkCompany:
		$_SESSION['companyId'] = $_POST['companyID'];
		$_SESSION['companyName'] = $_POST['companyName'];
		$queryData[] = new DBOperation(
			"UPDATE user
			SET company_id_foreign=?
			WHERE id_idx='".$_SESSION['userId']."'", 
			"s", 
			$_POST['companyID']);
		return true;
	case UpdateOperations::UpdateLocation:
		$queryData[] = new DBOperation(
			"UPDATE location
			SET name=?,
			address=?,
			lunch_dur_minutes=?
			WHERE id_idx=?", 
			"ssii", 
			$_POST['locationName'],$_POST['locationAdress'],$_POST['lunchBreakDuration'],$_POST['locationID']);
		return true;
	case UpdateOperations::UpdateRole:
		$isActive = isset($_POST['activeRole']) ? "true" : "false";
		$queryData[] = new DBOperation(
			"UPDATE role 
			SET name=?,
			color=?,
			note=?,
			active='".$isActive."'
			WHERE id_idx=?", 
			"sssi", 
			$_POST['roleName'],$_POST['roleColor'],$_POST['roleNote'],$_POST['roleID']);
		return true;
    case UpdateOperations::UpdateUser:
		$queryData[] = new DBOperation(
			"UPDATE user 
			SET first_name=?,
			last_name=?,
			father_initial=?,
			national_id_unique=?
			WHERE id_idx='".$_SESSION['userId']."'", 
			"ssss", 
			$_POST['firstName'],$_POST['lastName'],$_POST['fatherInitial'],$_POST['nationalId']);
		return true;
	case UpdateOperations::UpdateUserFull:
		$isActive = isset($_POST['activeUser']) || $_SESSION['userId'] == $_POST['userID'] ? "true" : "false";	// user cannot disable itself
		$plainPassword = $_POST['password'];
		if(strlen($plainPassword) > 0 && strlen($plainPassword) < 20){
			$encryptedPassword = hash('sha256', $plainPassword);
			$queryData[] = new DBOperation(
				"UPDATE user 
				SET role=?,
				first_name=?,
				last_name=?,
				father_initial=?,
				national_id_unique=?,
				contract_start_date=?,
				contract_end_date=?,
				workhours=?,
				password=?,
				active='".$isActive."'
				WHERE id_idx=?", 
				"issssssisi", 
				$_POST['role'],$_POST['firstName'],$_POST['lastName'],$_POST['fatherInitial'],$_POST['nationalId'],
				$_POST['contractStart'],$_POST['contractEnd'],$_POST['workTime'],$encryptedPassword,$_POST['userID']);
		}
		else{
			$queryData[] = new DBOperation(
				"UPDATE user 
				SET role=?,
				first_name=?,
				last_name=?,
				father_initial=?,
				national_id_unique=?,
				contract_start_date=?,
				contract_end_date=?,
				workhours=?,
				active='".$isActive."'
				WHERE id_idx=?", 
				"issssssii", 
				$_POST['role'],$_POST['firstName'],$_POST['lastName'],$_POST['fatherInitial'],$_POST['nationalId'],
				$_POST['contractStart'],$_POST['contractEnd'],$_POST['workTime'],$_POST['userID']);
		}
		return true;
	case UpdateOperations::UpdatePassword:
		$encryptedPassword = hash('sha256', $_POST['password']);
		$queryData[] = new DBOperation(
			"UPDATE user 
			SET password=?
			WHERE id_idx='".$_SESSION['userId']."'", 
			"s", 
			$encryptedPassword);
		return true;
	case UpdateOperations::UpdateWorkingHours:
		$queryData[] = new DBOperation(
			"UPDATE workhours 
			SET `00`=?,`01`=?,`02`=?,`03`=?,
			`04`=?,`05`=?,`06`=?,`07`=?,
			`08`=?,`09`=?,`10`=?,`11`=? 
			WHERE year=?
			AND company_id_foreign='".$_SESSION['companyId']."'", 
			"iiiiiiiiiiiii", 
			$_POST['00'],$_POST['01'],$_POST['02'],$_POST['03'],$_POST['04'],$_POST['05'],$_POST['06'],
			$_POST['07'],$_POST['08'],$_POST['09'],$_POST['10'],$_POST['11'],$_POST['selectedYear']);
		return true;
	case UpdateOperations::UpdateMeeting:
		$queryData[] = new DBOperation(
			"DELETE FROM user_meeting 
			WHERE meeting_id_external=?", 
			"i", 
			[$_POST['meeetingID']]);
		$queryData[] = new DBOperation(
			"UPDATE meeting 
			SET meeting_date=?,
			duration_minutes=?
			WHERE id_idx=?",
			"sii", 
			$_POST['meetingDate'],$_POST['meetingDuration'],$_POST['meeetingID']);
		foreach ($_POST['userSelect'] as $userID) {
			$queryData[] = new DBOperation(
				"INSERT INTO user_meeting (user_id_external, meeting_id_external, month_string) 
				VALUES (?, ?, ?)",
				"iis", 
				$userID, $_POST['meeetingID'], $_POST['monthString']);
		}
		return true;
	case UpdateOperations::UpdateHolidayReq:
		$result = mysqli_query($connection, "SELECT id_idx, start_date, end_date as endDate 
											FROM holiday
											WHERE '".$_POST['endDate']."' >= start_date
											AND '".$_POST['startDate']."' <= end_date
											AND user_id_foreign='".$_SESSION['userId']."'
											AND id_idx!='".$_POST['requestId']."'");
		if($result && mysqli_num_rows($result)){
			$error = "Holiday entry already exists between the selected dates!";
			return false;
		}

		$queryData[] = new DBOperation(
			"UPDATE holiday 
			SET start_date=?,
			end_date=?,
			holiday_type=?,
			status='Pending'
			WHERE id_idx=?",
			"sssi", 
			$_POST['startDate'],$_POST['endDate'],$_POST['holidayType'],$_POST['requestId']);
		return true;
	case UpdateOperations::ApproveRequest:
		$queryData[] = new DBOperation(
			"UPDATE holiday 
			SET status='Approved'
			WHERE id_idx=?",
			"i", 
			$_POST['requestId']);

		$currentDate = new DateTime($_POST['startDate']);
		$endDateTime = new DateTime($_POST['endDate']);
		while ($currentDate <= $endDateTime) {
			$year = $currentDate->format('Y');
			$month = $currentDate->format('m');
			$day = $currentDate->format('d');
			$dayWithoutLeadingZero = ltrim($day, '0');
			$monthString = $year.$month;

			$queryData[] = new DBOperation(
				"DELETE FROM shift
				WHERE month_string=?
				AND user_id_foreign=?
				AND month_day=?",
				"sii", 
				$monthString, $_POST['userId'], $dayWithoutLeadingZero);
			$queryData[] = new DBOperation(
				"INSERT INTO shift (start_time, end_time, role_id_foreign, lunch_break_duration, note, user_id_foreign, 
				month_string, month_day, ckin_time, ckout_time, location_id_foreign, company_id_foreign)
				VALUES('09:00', '17:00', null, '0',?,?,?,?, '09:00', '17:00', null, '".$_SESSION['companyId']."')",
				"siii", 
				$_POST['entryNote'], $_POST['userId'], $monthString, $dayWithoutLeadingZero);

			$currentDate->modify('+1 day');
		}
		return true;
	case UpdateOperations::RejectRequest:
		$queryData[] = new DBOperation(
			"UPDATE holiday 
			SET status='Rejected'
			WHERE id_idx=?",
			"i",
			$_POST['requestId']);
		return true;
	case UpdateOperations::UpdateShift:
		$queryData[] = new DBOperation(
			"UPDATE shift 
			SET start_time=?,
			end_time=?,
			role_id_foreign=?,
			lunch_break_duration=?,
			ckin_time=?,
			ckout_time=?,
			memo=?
			WHERE user_id_foreign=? 
			AND month_string=? 
			AND month_day=? 
			AND location_id_foreign=?",
			"ssiisssiiii", 
			$_POST['startTime'],$_POST['endTime'],$_POST['roleSelector'],$_POST['lunchBreakDuration'],$_POST['checkInTime'],
			$_POST['checkOutTime'],$_POST['shiftMemo'],$_POST['userID'],$_POST['monthString'],$_POST['selectedDay'],$_POST['locationID']);
		return true;
	case UpdateOperations::DeleteCompany:
		if($_POST['companyID'] == $_SESSION['companyId']){
			$error="Cannot delete the company to whom you are registered!";
			return false;
		}
		$queryData[] = new DBOperation(
			"DELETE FROM company
			WHERE id_idx=?",
			"i", 
			$_POST['companyID']);
		return true;
	case UpdateOperations::DeleteLocation:
		$queryData[] = new DBOperation(
			"DELETE FROM location
			WHERE id_idx=?",
			"i", 
			$_POST['locationID']);
		return true;
	case UpdateOperations::DeleteMeeting:
		$queryData[] = new DBOperation(
			"DELETE FROM meeting 
			WHERE id_idx=?",
			"i", 
			$_POST['meeetingID']);
		$queryData[] = new DBOperation(
			"DELETE FROM user_meeting 
			WHERE meeting_id_external=?",
			"i", 
			$_POST['meeetingID']);
		return true;
	case UpdateOperations::DeleteHolidayReq:
		$currentDate = new DateTime($_POST['startDate']);
		$endDateTime = new DateTime($_POST['endDate']);

		$queryData[] = new DBOperation(
			"DELETE FROM holiday 
			WHERE id_idx=?",
			"i", 
			$_POST['requestId']);

		while ($currentDate <= $endDateTime) {
			$year = $currentDate->format('Y');
			$month = $currentDate->format('m');
			$day = $currentDate->format('d');
			$dayWithoutLeadingZero = ltrim($day, '0');
			$monthString = $year.$month;

			$queryData[] = new DBOperation(
				"DELETE FROM shift
				WHERE month_string=?
				AND user_id_foreign=?
				AND month_day=?",
				"iii", 
				$monthString, $_POST['userId'], $dayWithoutLeadingZero);

			$currentDate->modify('+1 day');
		}
		return true;
	case UpdateOperations::DeleteSubRequest:
		$queryData[] = new DBOperation(
			"DELETE FROM holiday 
			WHERE id_idx=?",
			"i", 
			$_POST['requestId']);
		return true;
	case UpdateOperations::DeleteShift:
		$queryData[] = new DBOperation(
			"DELETE FROM shift
			WHERE user_id_foreign=? 
			AND month_string=? 
			AND month_day=?
			AND (location_id_foreign=? OR location_id_foreign IS NULL)",
			"iiii", 
			$_POST['userID'], $_POST['monthString'], $_POST['selectedDay'], $_POST['locationID']);
		return true;
	case UpdateOperations::CreateRegistration:
		$_SESSION['registered'] = "true";
		$queryData[] = new DBOperation(
			"DELETE FROM notification
			WHERE user_id_foreign='".$_SESSION['userId']."'",
			"", 
			[]);
		$queryData[] = new DBOperation(
			"INSERT INTO notification (endpoint_token, user_id_foreign)
			VALUES (?,'".$_SESSION['userId']."')",
			"s", 
			$_POST['token']);
		return true;
	case UpdateOperations::DeleteRegistration:
		unset($_SESSION['registered']);
		$queryData[] = new DBOperation(
			"DELETE FROM notification
			WHERE user_id_foreign='".$_SESSION['userId']."'",
			"", 
			[]);
		return true;
	case UpdateOperations::SubmitCheckin:
		$queryData[] = new DBOperation(
			"UPDATE shift 
			SET ckin_time=?,
			ckout_time=?,
			lunch_break_duration=?,
			memo=?
			WHERE id_idx=?",
			"ssisi", 
			$_POST['checkInTime'], $_POST['checkOutTime'], $_POST['lunchBreakDuration'], $_POST['shiftMemo'], $_POST['shiftID']);
		return true;
	case UpdateOperations::CreateTemplate:
		$year = intval(substr($_POST['monthString'], 0, 4));
		$month = intval(substr($_POST['monthString'], 4, 2)); // 1-based
		$weekdaysTemplate = [
			0 => $_POST['templateSunday'] ?? false,
			1 => $_POST['templateMonday'] ?? false,
			2 => $_POST['templateTuesday'] ?? false,
			3 => $_POST['templateWednesday'] ?? false,
			4 => $_POST['templateThursday'] ?? false,
			5 => $_POST['templateFriday'] ?? false,
			6 => $_POST['templateSaturday'] ?? false,
		];
		$templateOverride = $_POST['templateOverride'] ?? false;

		$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month+1, $year);
		$weekday = date('w', mktime(0, 0, 0, $month+1, 1, $year));

		$daysToProcess = [];
		for ($day = 1; $day <= $daysInMonth; $day++) {
			if (!empty($weekdaysTemplate[$weekday])) {
				$daysToProcess[] = $day;
			}
			$weekday = ($weekday + 1) % 7;
		}

		foreach ($daysToProcess as $day) {
			if ($templateOverride) {
				$queryData[] = new DBOperation(
					"DELETE FROM shift
					WHERE user_id_foreign=? 
					AND month_string=? 
					AND month_day=$day
					AND note = ''
					AND (location_id_foreign=? OR location_id_foreign IS NULL)",
					"iii", 
					$_POST['userID'], $_POST['monthString'], $_POST['locationID']);
			}

			$queryData[] = new DBOperation(
				"INSERT INTO shift (start_time, end_time, role_id_foreign, lunch_break_duration, note,
				user_id_foreign, month_string, month_day, ckin_time, ckout_time, location_id_foreign, company_id_foreign, memo)
				SELECT ?,?,?,?,'',?,?,$day,NULL,NULL,?,'".$_SESSION['companyId']."',''
				FROM DUAL
				WHERE NOT EXISTS (
				SELECT 1 FROM shift
				WHERE user_id_foreign = ?
				  AND month_string = ?
				  AND month_day = $day
				  AND (location_id_foreign = ? OR location_id_foreign IS NULL))",
				"ssiiiiiiii",
				$_POST['startTimeTemplate'], $_POST['endTimeTemplate'], $_POST['roleSelectorTemplate'], $_POST['lunchBreakDuration'],
				$_POST['userID'], $_POST['monthString'], $_POST['locationID'],
				$_POST['userID'], $_POST['monthString'], $_POST['locationID']);
		}
		return true;
    default:
		return false;
	}
}

// Request Handling
include("db_connect.php");

$queryOperations = array();
$errorString = "";
if(GetDBOperation($dbConnection, $_GET['oper'], $queryOperations, $errorString)) {
	if($querryDebugMode){
		http_response_code(501); // NOT MODIFIED
		foreach ($queryOperations as $queryOperation) {
			var_dump($queryOperation);
		}
		exit;
	}
	else{
		try{
			$statement = mysqli_stmt_init($dbConnection);
			mysqli_begin_transaction($dbConnection);

			//$result = mysqli_multi_query($dbConnection, $operationQuerry);
			foreach ($queryOperations as $queryOperation) {
				$queryOperation->execute($statement);
			}
			mysqli_commit($dbConnection);

			http_response_code(200); // OK

		} catch (mysqli_sql_exception $e) {
			mysqli_rollback($dbConnection);

			http_response_code(400); // BAD REQUEST
			echo 'Error: ' . $e->getMessage();
		}
		finally{
			mysqli_stmt_close($statement);
		}
	}
}
else {
	if(!empty($errorString)){
		http_response_code(403); // FORBIDDEN
		echo $errorString;
	}
	else{
		http_response_code(404); // NOT FOUND
		echo("Requested invalid operation with ID=".$_GET['oper']);
	}
}
	
mysqli_close($dbConnection);

?>