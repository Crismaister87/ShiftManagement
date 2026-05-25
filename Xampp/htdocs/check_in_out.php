<?php
session_start();

	include("php/db_connect.php");
	include("php/core.php");

	validate_login();
?>

<!DOCTYPE html>
<html>

<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="css/style.css">
	<script src="js/DOMHandlers.js"></script>
</head>

<body>
<?php include 'header.php';?>
<div class="main">
    </br><table id="checkinTable"></table>
    
    <div id="checkInModal" class="modal">
		<div class="modal-content-base modal-content-ckin">	
            <form id="checkInForm">
	            Date:<div id="dateString" class="modal-data"></div></br></br>

                <label for="checkInTime">Check In:</label><input type="time" id="checkInTime" name="checkInTime" class="input">
	            <label for="checkOutTime">Check Out:</label><input type="time" id="checkOutTime" name="checkOutTime" class="input">
                <label for="lunchBreakDuration">Lunch Break Duration:</label><input type="text" id="lunchBreakDuration" name="lunchBreakDuration" class="input">
                </br></br><textarea id="shiftMemo" name="shiftMemo" rows="4" cols="50"></textarea></br></br>

	            <input type="submit" value="Submit" id="submitTimeButton" class="button-half">
                <button type="button" id="closeModal" onclick="CloseCheckInModal()" class="button-half">Close</button>
            </form>
        </div>
	</div>
</div>

<script>
    let checkinTable = new DOMHandlers.TableHandler("checkinTable", Data.DBGetOperations.CheckInEntries, "", function () {
        checkinTable.setHeader("Date", "Start Time", "End Time", "Check In Time", "Check Out Time", "Lunch Break");

        Data.addFormListener(Data.DBSetOperations.SubmitCheckin, "submitTimeButton", "checkInForm", function(queryWriter){
			let checkInData = checkinTable.getCallbackData();
			if(checkInData){
				queryWriter.addFormData("shiftID", checkInData.value("ID"));
				queryWriter.pushData(function(){});
			}
		});

        checkinTable.setRowCallback(function(rowIndex, rowData, row) {
			if(rowData != null){
                let now = new Date();
                let startTime = new Date(rowData.value("dateString")+'T'+rowData.value("startTme"));
                startTime.setMonth(startTime.getMonth());

                let endTime = new Date(rowData.value("dateString")+'T'+rowData.value("endTme"));
                endTime.setMonth(endTime.getMonth());
                if(startTime > endTime){
                    endTime.setDate(endTime.getDate() + 1);
                }

                let showModal = false;
                if(now > startTime){
                    showModal = true;
                    document.getElementById("checkInTime").value = rowData.value("checkInTime");

                    document.getElementById("checkOutTime").value = null;
                    document.getElementById("checkOutTime").disabled = false;
                    document.getElementById("checkOutTime").classList.remove("disabled-text");

                    console.log(now + " " + endTime);
                    if(endTime > now){
                        document.getElementById("checkOutTime").value = rowData.value("checkOutTime");
                        document.getElementById("checkOutTime").disabled = true;
                        document.getElementById("checkOutTime").classList.add("disabled-text");
                    }
                }
                    
                if(showModal){
                    document.getElementById("dateString").textContent = rowData.value("dateString");
                    document.getElementById("lunchBreakDuration").value = rowData.value("lunchBreakDuration");
                    document.getElementById("shiftMemo").textContent = rowData.value("shiftMemo");
                    const modal = document.getElementById("checkInModal");
			        modal.style.display = "block";        
                }
                else{
                    alert("You cannot submit in advance! Try selecting another row!");
                }
			}  
		});
    }, "dateString", "startTme", "endTme", "checkInTime", "checkOutTime", "lunchBreakDuration");

    
    function CloseCheckInModal() {
		if(checkinTable){
			checkinTable.clearCallbackStorage();
		}

		const modal = document.getElementById("checkInModal");
		modal.style.display = "none";
	}
</script>

</body>
</html>
