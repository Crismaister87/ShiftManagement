<?php
enum AccessOperations : int {
	case CompanyList = 0;
	case LocationList = 1;
	case RoleList = 2;
	case UserList = 3;
	case UserData = 4;
	case UserListFullName = 5;
	case UserListNoOwner = 6;
	case UserListOwner = 7;
	case WorkHours = 8;
	case MeetingList = 9;
	case HolidayReqUser = 10;
	case HolidayReqList = 11;
	case CalendarEntries = 12;
	case CheckInEntries = 13;
}

enum UpdateOperations : int {
	case CreateCompany = 0;
	case CreateLocation = 1;
	case CreateRole = 2;
	case CreateUser = 3;
	case CreateWorkingHours = 4;
	case CreateMeeting = 5;
	case CreateHolidayReq = 6;
	case CreateShift = 7;
	case SelectWorkCompany = 8;
	case UpdateLocation = 9;
	case UpdateRole = 10;
	case UpdateUser = 11;
	case UpdateUserFull = 12;
	case UpdatePassword = 13;
	case UpdateWorkingHours = 14;
	case UpdateMeeting = 15;
	case UpdateHolidayReq = 16;
	case ApproveRequest = 17;
	case RejectRequest = 18;
	case UpdateShift = 19;
	case DeleteCompany = 20;
	case DeleteLocation = 21;
	case DeleteMeeting = 22;
	case DeleteHolidayReq = 23;
	case DeleteSubRequest = 24;
	case DeleteShift = 25;
	case CreateRegistration = 26;
	case DeleteRegistration = 27;
	case SubmitCheckin = 28;
	case CreateTemplate = 29;
}
?>