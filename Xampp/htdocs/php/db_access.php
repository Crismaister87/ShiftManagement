<?php
include 'operations.php';

session_start();
date_default_timezone_set("Europe/Bucharest");

// Factory for DB requests - build new Request Handler here based on $operation id
function BuildDBRequestHandler($operation) {
	switch ($operation) {
	case AccessOperations::CompanyList:
        return new DBReq_CompanyList("CompanyList");
	case AccessOperations::LocationList:
        return new DBReq_LocationList("LocationList");
	case AccessOperations::RoleList:
        return new DBReq_RoleList("RoleList");
	case AccessOperations::UserList:
        return new DBReq_UserList("UserList");
	case AccessOperations::UserData:
        return new DBReq_UserData("UserData");
	case AccessOperations::UserListFullName:
        return new DBReq_UserListFullName("UserListFullName");
	case AccessOperations::UserListNoOwner:
        return new DBReq_UserListNoOwner("UserListNoOwner");
	case AccessOperations::UserListOwner:
        return new DBReq_UserListOwner("UserListOwner");
	case AccessOperations::WorkHours:
        return new DBReq_WorkHours("WorkHours");
	case AccessOperations::MeetingList:
        return new DBReq_MeetingsList("MeetingList");
	case AccessOperations::HolidayReqUser:
        return new DBReq_HolidayListPersonal("HolidayReqUser");
	case AccessOperations::HolidayReqList:
        return new DBReq_HolidayListAll("HolidayReqList");
	case AccessOperations::CalendarEntries:
        return new DBReq_CalendarEntries("CalendarEntries");
	case AccessOperations::CheckInEntries:
        return new DBReq_CheckInEntries("CheckInEntries");
    default:
		return null;
	}
}

// Request Handlers - add Request Handler by extending DBRequestHandler

abstract class DBRequestHandler {
	private $DataName;
	public $Headers = array();

	public function __construct($name){
		$this->DataName = $name;
		$this->InitializeHeaders();
	}

	protected function InsertHeader($dbTableHeader, $alias = "")  {
		if(empty($alias)){
			$this->Headers[$dbTableHeader] = $dbTableHeader;
		}
		else{
			$this->Headers[$dbTableHeader] = $alias;
		}
	}

	public function HandleResult(&$querryResult) {
		$DOMDoc = new DOMDocument();
	
		$XMLRoot = $DOMDoc->createElement($this->DataName);
		$DOMDoc->appendChild($XMLRoot);

		while($querryResultRow = mysqli_fetch_array($querryResult)){
			$XMLChildEntry = $DOMDoc->createElement("entry_data");
			$XMLRoot->appendChild($XMLChildEntry);
			foreach ($this->Headers as $dbTableHeader => &$alias) {
				$XMLChildNode = $DOMDoc->createElement($alias, $querryResultRow[$dbTableHeader]);
				$XMLChildEntry->appendChild($XMLChildNode);
			}
		}

		header("Content-Type: application/xml; charset=utf-8");
		echo $DOMDoc->saveXML();
	}

	abstract public function InitializeHeaders();
	abstract public function Querry();
	abstract public function Bind(&$statement);
}

class DBReq_UserList extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("userId", "ID");
		$this->InsertHeader("username");
		$this->InsertHeader("role");
		$this->InsertHeader("first_name", "firstName");
		$this->InsertHeader("last_name", "lastName");
		$this->InsertHeader("father_initial", "fatherInitial");
		$this->InsertHeader("national_id_unique", "nationalID");
		$this->InsertHeader("contract_start_date", "contractStartDate");
		$this->InsertHeader("contract_end_date", "contractEndDate");
		$this->InsertHeader("workhours", "workTime");
		$this->InsertHeader("active");
	}

	public function Querry() {
		return "SELECT user.id_idx as userId, username, role, first_name, last_name, father_initial, national_id_unique,
				contract_start_date, contract_end_date, workhours, active
				FROM user
				INNER JOIN company 
				ON user.company_id_foreign=company.id_idx 
				AND company.id_idx='".$_SESSION['companyId']."'";
	}

	public function Bind(&$statement) {	}
}

class DBReq_UserListNoOwner extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("userId", "ID");
		$this->InsertHeader("username");
		$this->InsertHeader("first_name", "firstName");
		$this->InsertHeader("last_name", "lastName");
		$this->InsertHeader("father_initial", "fatherInitial");
		$this->InsertHeader("contract_start_date", "contractStartDate");
		$this->InsertHeader("contract_end_date", "contractEndDate");
		$this->InsertHeader("work_hours", "workHours");
		$this->InsertHeader("active");
		$this->InsertHeader("displayType");
		$this->InsertHeader("totalMeetingsDuration");
	}

	public function Querry()  {
		
		return "SELECT user.id_idx as userId, username, first_name, last_name, father_initial, 
				contract_start_date, contract_end_date,  user.active, 'true' AS displayType,
				COALESCE(IF(user.workhours <> 0, user.workhours, (
					SELECT workhours.".$_GET['month']."
					FROM workhours
					WHERE workhours.year = ?
					LIMIT 1
				)), 0) AS work_hours , 
				COALESCE(SUM(meeting.duration_minutes), 0) AS totalMeetingsDuration
				FROM user
				LEFT JOIN company ON user.company_id_foreign=company.id_idx 
				LEFT JOIN user_meeting ON user.id_idx = user_meeting.user_id_external
				LEFT JOIN meeting ON user_meeting.meeting_id_external = meeting.id_idx AND user_meeting.month_string = ?
				WHERE company.id_idx='".$_SESSION['companyId']."' AND active = 'true'
				GROUP BY user.id_idx";
	}

	public function Bind(&$statement) {
		$monthString = $_GET['year'].$_GET['month'];
		$statement->bind_param('ss', $_GET['year'], $monthString);
	}
}

class DBReq_UserListOwner extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("userId", "ID");
		$this->InsertHeader("username");
		$this->InsertHeader("first_name", "firstName");
		$this->InsertHeader("last_name", "lastName");
		$this->InsertHeader("father_initial", "fatherInitial");
		$this->InsertHeader("contract_start_date", "contractStartDate");
		$this->InsertHeader("contract_end_date", "contractEndDate");
		$this->InsertHeader("work_hours", "workHours");
		$this->InsertHeader("active");
		$this->InsertHeader("displayType");
		$this->InsertHeader("totalMeetingsDuration");
	}

	public function Querry()  {
		$monthString = $_GET['year'].$_GET['month'];
		return "SELECT user.id_idx as userId, username, first_name, last_name, father_initial, 
				contract_start_date, contract_end_date,  user.active, IF(user.id_idx = ".$_SESSION['userId'].", 'owner', 'false') as displayType,
				COALESCE(IF(user.workhours <> 0, user.workhours, (
					SELECT workhours.".$_GET['month']."
					FROM workhours
					WHERE workhours.year = ?
					LIMIT 1
				)), 0) AS work_hours , 
				COALESCE(SUM(meeting.duration_minutes), 0) AS totalMeetingsDuration
				FROM user
				LEFT JOIN company ON user.company_id_foreign=company.id_idx 
				LEFT JOIN user_meeting ON user.id_idx = user_meeting.user_id_external
				LEFT JOIN meeting ON user_meeting.meeting_id_external = meeting.id_idx AND user_meeting.month_string = ?
				WHERE company.id_idx='".$_SESSION['companyId']."' AND active = 'true'
				GROUP BY user.id_idx";
	}

	public function Bind(&$statement) {
		$monthString = $_GET['year'].$_GET['month'];
		$statement->bind_param('ss', $_GET['year'], $monthString);
	}
}

class DBReq_CompanyList extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("id_idx", "ID");
		$this->InsertHeader("name", "companyName");
	}

	public function Querry()  {
		return "SELECT id_idx, name 
				FROM company";
	}

	public function Bind(&$statement) {	}
}

class DBReq_LocationList extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("locationID", "ID");
		$this->InsertHeader("locName", "locationName");
		$this->InsertHeader("address", "locationAdress");
		$this->InsertHeader("lunch_dur_minutes", "lunchBreakDuration");
		$this->InsertHeader("comName", "companyName");
	}

	public function Querry()  {
		return "SELECT location.id_idx as locationID, location.name as locName, location.address, location.lunch_dur_minutes, company.name as comName
				FROM location INNER JOIN company 
				ON location.company_id_foreign=company.id_idx 
				AND company.id_idx='".$_SESSION['companyId']."'";
	}

	public function Bind(&$statement) {	}
}

class DBReq_RoleList extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("roleID", "ID");
		$this->InsertHeader("roleName", "roleName");
		$this->InsertHeader("color", "roleColor");
		$this->InsertHeader("note", "roleNote");
		$this->InsertHeader("active", "isActive");
		$this->InsertHeader("comName", "companyName");
	}

	public function Querry()  {
		return "SELECT role.id_idx as roleID, role.name as roleName, role.color, role.note, role.active, company.name as comName
				FROM role INNER JOIN company 
				ON role.company_id_foreign=company.id_idx 
				AND company.id_idx='".$_SESSION['companyId']."'";
	}

	public function Bind(&$statement) {	}
}

class DBReq_UserData extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("username", "username");
		$this->InsertHeader("role", "role");
		$this->InsertHeader("password", "password");
		$this->InsertHeader("first_name", "firstName");
		$this->InsertHeader("last_name", "lastName");
		$this->InsertHeader("father_initial", "fatherInitial");
		$this->InsertHeader("national_id_unique", "nationalId");
		$this->InsertHeader("company_id_foreign", "companyId");
		$this->InsertHeader("contract_start_date", "contractStart");
		$this->InsertHeader("contract_end_date", "contractEnd");
		$this->InsertHeader("workhours", "workTime");
	}

	public function Querry()  {
		return "SELECT username, role, password, first_name, last_name,
				father_initial, national_id_unique, company_id_foreign, 
				contract_start_date, contract_end_date, workhours
				FROM user
				WHERE id_idx ='".$_SESSION['userId']."'";
	}

	public function Bind(&$statement) {	}
}

class DBReq_CalendarEntries extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("start_time", "startTime");
		$this->InsertHeader("end_time", "endTime");
		$this->InsertHeader("role_id_foreign", "roleID");
		$this->InsertHeader("lunch_break_duration", "lunchBreakDuration");
		$this->InsertHeader("note", "entryNote");
		$this->InsertHeader("ckin", "checkInTime");
		$this->InsertHeader("ckout", "checkOutTime");
		$this->InsertHeader("user_id_foreign", "userID");
		$this->InsertHeader("month_day", "selectedDay");
		$this->InsertHeader("memo", "shiftMemo");
	}

	public function Querry()  {
		return "SELECT id_idx, start_time, end_time, role_id_foreign, lunch_break_duration, note,
				COALESCE(ckin_time, '') AS ckin, COALESCE(ckout_time, '') AS ckout,  user_id_foreign, month_day, memo
				FROM shift
				WHERE month_string=?
				AND company_id_foreign='".$_SESSION['companyId']."'
				AND (location_id_foreign=? OR location_id_foreign IS NULL)";
	}

	public function Bind(&$statement) {
		$statement->bind_param('si', $_GET['monthString'], $_GET['locationId']);
	}
}


class DBReq_WorkHours extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("year", "year");
		$this->InsertHeader("00", "_00");
		$this->InsertHeader("01", "_01");
		$this->InsertHeader("02", "_02");
		$this->InsertHeader("03", "_03");
		$this->InsertHeader("04", "_04");
		$this->InsertHeader("05", "_05");
		$this->InsertHeader("06", "_06");
		$this->InsertHeader("07", "_07");
		$this->InsertHeader("08", "_08");
		$this->InsertHeader("09", "_09");
		$this->InsertHeader("10", "_10");
		$this->InsertHeader("11", "_11");
	}

	public function Querry()  {
		return "SELECT * FROM workhours
				WHERE year=?
				AND company_id_foreign='".$_SESSION['companyId']."'";
	}

	public function Bind(&$statement) {
		$statement->bind_param('s', $_GET['year']);
	}
}

class DBReq_MeetingsList extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("id_idx", "ID");
		$this->InsertHeader("meeting_date", "date");
		$this->InsertHeader("duration_minutes", "duration");
	}

	public function Querry()  {
		return "SELECT id_idx, meeting_date, duration_minutes FROM meeting
				WHERE company_id_foreign='".$_SESSION['companyId']."'";
	}

	public function Bind(&$statement) { }
}

class DBReq_HolidayListPersonal extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("id_idx", "ID");
		$this->InsertHeader("startDate", "startDate");
		$this->InsertHeader("endDate", "endDate");
		$this->InsertHeader("holiday_type", "holidayType");
		$this->InsertHeader("status", "reqStatus");
	}

	public function Querry()  {
		return "SELECT id_idx, start_date as startDate, end_date as endDate, holiday_type, status 
				FROM holiday
				WHERE user_id_foreign='".$_SESSION['userId']."'";
	}

	public function Bind(&$statement) { }
}

class DBReq_HolidayListAll extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("requestId", "ID");
		$this->InsertHeader("startDate", "startDate");
		$this->InsertHeader("endDate", "endDate");
		$this->InsertHeader("status", "reqStatus");
		$this->InsertHeader("holiday_type", "holidayType");
		$this->InsertHeader("username", "username");
		$this->InsertHeader("userId", "userId");
	}

	public function Querry()  {
		return "SELECT holiday.id_idx as requestId, holiday.start_date as startDate, 
				holiday.end_date as endDate, holiday.status, holiday.holiday_type,
				user.username, user.id_idx as userId
				FROM holiday
				INNER JOIN user
				WHERE holiday.user_id_foreign=user.id_idx
				AND holiday.company_id_foreign='".$_SESSION['companyId']."'";
				//AND holiday_request.user_id_foreign!='".$_SESSION['userId']."'	also admin
	}

	public function Bind(&$statement) { }
}

class DBReq_UserListFullName extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("id_idx", "ID");
		$this->InsertHeader("username", "username");
		$this->InsertHeader("full_name", "fullName");
	}

	public function Querry()  {
		return "SELECT id_idx, username, CONCAT(first_name, ' ', father_initial, ' ', last_name) as full_name
				FROM user";
	}

	public function Bind(&$statement) { }
}

class DBReq_CheckInEntries extends DBRequestHandler {
	public function InitializeHeaders()  {
		$this->InsertHeader("id_idx", "ID");
		$this->InsertHeader("dateString");
		$this->InsertHeader("start_time", "startTme");
		$this->InsertHeader("end_time", "endTme");
		$this->InsertHeader("ckin_time", "checkInTime");
		$this->InsertHeader("ckout_time", "checkOutTime");
		$this->InsertHeader("lunch_break_duration", "lunchBreakDuration");
		$this->InsertHeader("memo", "shiftMemo");	
	}

	public function Querry()  {
		
		return "SELECT id_idx, DATE_FORMAT(DATE_ADD(STR_TO_DATE(CONCAT(month_string, LPAD(month_day, 2, '0')), '%Y%m%d'),INTERVAL 1 MONTH),'%Y-%m-%d') AS dateString
				, start_time, end_time, ckin_time, ckout_time, lunch_break_duration, memo
				FROM shift
				WHERE (month_string=? OR month_string=?)
				AND user_id_foreign='".$_SESSION['userId']."'
				AND location_id_foreign IS NOT NULL";
	}

	public function Bind(&$statement) {
		$currentDate = new DateTimeImmutable();
		$currentMonth = $currentDate->sub(new DateInterval('P1M'))->format('Ym');
		$previousMonth = $currentDate->sub(new DateInterval('P2M'))->format('Ym');
		$statement->bind_param('ss', $currentMonth, $previousMonth);
	}
}

// Request Handling

include("db_connect.php");
$operation = AccessOperations::tryFrom($_GET['oper']);
$operationHandler = BuildDBRequestHandler($operation);
if($operationHandler != null) {
	try{
		$statement = $dbConnection->prepare($operationHandler->Querry());
		$operationHandler->Bind($statement);
		$statement->execute();

		$result = $statement->get_result();
		if($result && mysqli_num_rows($result)){
			$operationHandler->HandleResult($result);
			mysqli_free_result($result);
		}
		else{
			http_response_code(204); // NO CONTENT
			exit;
		}
		$statement->close();
	} catch (mysqli_sql_exception $e) {
		http_response_code(400); // BAD REQUEST
		echo mysqli_error($dbConnection);
		// call operationHandler here with error for user
	}
}
else {
	http_response_code(404); // NOT FOUND
	exit;
}
	
mysqli_close($dbConnection);

?>