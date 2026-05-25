<?php
session_start();

	include("php/db_connect.php");
	include("php/core.php");

	validate_login();
	validate_role(1);
?>

<!DOCTYPE html>
<html>

<head>
	<link rel="stylesheet" href="css/style.css">
	<script src="js/DOMHandlers.js"></script>
	<script src="js/Enums.js"></script>
</head>

<body>
<?php include 'header.php';?>
<div class="main">
	</br><table id="requestTable"></table>

	<div id="requestModal" class="modal">
		<div class="modal-content-base modal-content-holiday">	
			<form id="requestForm">
				<input type="date" id="reqStartDate" name="reqStartDate" disabled class="input-holiday" style="color: white;"></input> - 
				<input type="date" id="reqEndDate" name="reqEndDate" disabled class="input-holiday" style="color: white;"></input></br>
				<select name="holidayType" id="holidayType" disabled class="input"></select>
				<input type="text" id="statusText" name="statusText" disabled class="input" style="color: white;"></input></br></br></br>

				<div id="holidayUsers" class="validation-output"></div></br></br>

				<input type="submit" value="Approve" id="approveRequestButton" class="button-quad">
				<input type="submit" value="Reject" id="rejectRequestButton" class="button-quad">
				<input type="submit" value="Delete" id="deleteRequestButton" class="button-quad">
				<button type="button" id="CloseData" onclick="CloseRequestModal()" class="button-quad">Close</button>
			</form>
		</div>
	</div>
</div>

<script type="text/JavaScript">
	let requestTable = new DOMHandlers.TableHandler("requestTable", Data.DBGetOperations.HolidayReqList, "", function () {
		requestTable.setHeader("Start Date", "End Date", "Status", "Type", "User");

		let holidayType = document.getElementById("holidayType");
		for (const [key, value] of Enums.HolidayTypesText) {
			const newOption = document.createElement("option");
			newOption.value = key;
			newOption.text = value;
			holidayType.appendChild(newOption);
		}

		Data.addFormListener(Data.DBSetOperations.ApproveRequest, "approveRequestButton", "requestForm", function(queryWriter){
			let requestData = requestTable.getCallbackData();
			if(requestData){
				let startDate = document.getElementById("reqStartDate").valueAsDate; 
				let endDate = document.getElementById("reqEndDate").valueAsDate; 

				queryWriter.addFormData("startDate", `${startDate.getFullYear()}-${String(startDate.getMonth()).padStart(2, '0')}-${String(startDate.getDate()).padStart(2, '0')}`);
				queryWriter.addFormData("endDate", `${endDate.getFullYear()}-${String(endDate.getMonth()).padStart(2, '0')}-${String(endDate.getDate()).padStart(2, '0')}`);
				
				const selectElement  = document.getElementById("holidayType")
				const selectedIndex = selectElement.selectedIndex;
				queryWriter.addFormData("entryNote", selectElement.options[selectedIndex].value);

				queryWriter.addFormData("requestId", requestData.value("ID"));
				queryWriter.addFormData("userId", requestData.value("userId"));
				queryWriter.pushData(function(){});
			}
		}, true);

		Data.addFormListener(Data.DBSetOperations.RejectRequest, "rejectRequestButton", "requestForm", function(queryWriter){
			let requestData = requestTable.getCallbackData();
			if(requestData){
				queryWriter.addFormData("requestId", requestData.value("ID"));
				queryWriter.pushData(function(){});
			}
		}, true);

		Data.addFormListener(Data.DBSetOperations.DeleteHolidayReq, "deleteRequestButton", "requestForm", function(queryWriter){
			let requestData = requestTable.getCallbackData();
			if(requestData){
				let startDate = document.getElementById("reqStartDate").valueAsDate; 
				let endDate = document.getElementById("reqEndDate").valueAsDate; 
			
				queryWriter.addFormData("startDate", `${startDate.getFullYear()}-${String(startDate.getMonth()).padStart(2, '0')}-${String(startDate.getDate()).padStart(2, '0')}`);
				queryWriter.addFormData("endDate", `${endDate.getFullYear()}-${String(endDate.getMonth()).padStart(2, '0')}-${String(endDate.getDate()).padStart(2, '0')}`);
			
				queryWriter.addFormData("requestId", requestData.value("ID"));
				queryWriter.addFormData("userId", requestData.value("userId"));
				queryWriter.pushData(function(){});
			}
		}, true);

		requestTable.setRowCallback(function(rowIndex, rowData) {
			if(rowData != null){
				document.getElementById("reqStartDate").valueAsDate = new Date(rowData.value("startDate"));
				document.getElementById("reqEndDate").valueAsDate = new Date(rowData.value("endDate"));
				document.getElementById("holidayType").value = rowData.value("holidayType");
				document.getElementById("statusText").value = rowData.value("reqStatus");

				if(rowData.value("reqStatus") == "Pending"){
					document.getElementById("approveRequestButton").disabled = false;
					document.getElementById("approveRequestButton").classList.remove("disabled");

					document.getElementById("rejectRequestButton").disabled = false;
					document.getElementById("rejectRequestButton").classList.remove("disabled");

					document.getElementById("deleteRequestButton").disabled = true;
					document.getElementById("deleteRequestButton").classList.add("disabled");
				}
				else{
					document.getElementById("approveRequestButton").disabled = true;
					document.getElementById("approveRequestButton").classList.add("disabled");

					document.getElementById("rejectRequestButton").disabled = true;
					document.getElementById("rejectRequestButton").classList.add("disabled");

					document.getElementById("deleteRequestButton").disabled = false;
					document.getElementById("deleteRequestButton").classList.remove("disabled");
				}

				validateRequest();
				const modal = document.getElementById("requestModal");
				modal.style.display = "block";
			}			
		});
	}, "startDate", "endDate", "reqStatus", "holidayType", "username");

	function CloseRequestModal(){
		if(requestTable){
			requestTable.clearCallbackStorage();
		}

		const modal = document.getElementById("requestModal");
		modal.style.display = "none";
	}

	let ruleValidator = new Data.RuleValidator("holidayUsers", Data.DBCheckRule.UsersInHoliday)
	function validateRequest(){
		let requestData = requestTable.getCallbackData();
		if(requestData){
			let startDate = document.getElementById("reqStartDate").valueAsDate; 
			let endDate = document.getElementById("reqEndDate").valueAsDate; 

			let dataObject = {
				startDate: `${startDate.getFullYear()}-${String(startDate.getMonth()).padStart(2, '0')}-${String(startDate.getDate()).padStart(2, '0')}`,
				endDate: `${endDate.getFullYear()}-${String(endDate.getMonth()).padStart(2, '0')}-${String(endDate.getDate()).padStart(2, '0')}`,
				userId: requestData.value("userId")
			} 
			ruleValidator.validate(dataObject);
		}
	}
</script>

</body>
</html>
