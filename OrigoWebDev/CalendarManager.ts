namespace Calendar {

	const Config = {
		PixelPerMinute: 0.5,
		DefaultLunchBreakDuration: 30,
	} as const;

	class CSVUtils {
		public static wrap(value: string | number): string {
			const str = (value === null || value === undefined) ? "" : String(value);
			return `"${str}"`;
		}

		public static sanitize(value: string | number): string {
			let str = (value === null || value === undefined) ? "" : String(value);

			// Neutralize Formula Injection for Excel
			if (str.length > 0 && ['=', '+', '-', '@'].includes(str.charAt(0))) {
				str = "'" + str;
			}

			// Escape double quotes by doubling them and wrap in quotes
			return `"${str.replace(/"/g, '""')}"`;
		}
	}

	export class ShiftList {
		private _ShiftColor: string;
		public _Head: Shift | null;

		constructor(shiftColor: string) {
			this._ShiftColor = shiftColor;
			this._Head = null;
		}

		public addShift(startHour: number, startMinute: number, endHour: number, endMinute: number, employee: string): void {
			if (!this._Head) {
				this._Head = new Shift(startHour, startMinute, endHour, endMinute, employee);
			}
			else {
				this._Head.addShift(startHour, startMinute, endHour, endMinute, employee, this);
			}
		}

		public printShift(divContainer: HTMLDivElement) {
			if (this._Head) {
				this._Head.printShift(divContainer, this._ShiftColor);
			}
		}
	}

	class Shift {
		private _RowDataString: string;
		private _StartTime: number;
		private _EndTime: number;

		private _StartTimeString: string;
		private _EndTimeString: string;

		private _Size: number;
		private _Top: number;

		private _Next: Shift | null;
		private _Prev: Shift | null;

		constructor(startHour: number, startMinute: number, endHour: number, endMinute: number, rowData: string) {
			this._RowDataString = rowData;

			this._StartTime = startHour * 60 + startMinute;
			this._StartTimeString = this.timeToString(startHour) + ":" + this.timeToString(startMinute);

			this._EndTime = endHour * 60 + endMinute;
			this._EndTimeString = this.timeToString(endHour) + ":" + this.timeToString(endMinute);

			this._Size = (this._EndTime - this._StartTime) * Config.PixelPerMinute;
			this._Top = this._StartTime * Config.PixelPerMinute;

			this._Next = null;
			this._Prev = null;
		}

		/* SHIFT LIST MANAGEMENT */
		public addShift(startHour: number, startMinute: number, endHour: number, endMinute: number, employee: string, shiftList: ShiftList): void {
			const newStartTime = startHour * 60 + startMinute;
			const newEndTime = endHour * 60 + endMinute;

			if (newStartTime == this._StartTime && newEndTime == this._EndTime) {
				this.addRowData(employee);
				return;
			}

			// CASE 0
			if (newEndTime <= this._StartTime) {
				this.addShiftBefore(startHour, startMinute, endHour, endMinute, employee, shiftList);
			}
			else {
				if (newStartTime < this._StartTime) {
					this.addShiftBefore(startHour, startMinute, Math.floor(this._StartTime / 60), this._StartTime % 60, employee, shiftList)

					// CASE 1
					if (newEndTime <= this._EndTime) {
						this.addShiftAfter(endHour, endMinute, Math.floor(this._EndTime / 60), this._EndTime % 60, this._RowDataString, shiftList);
						this.setEndHour(endHour, endMinute);
					}	// CASE 2
					else {
						this.addShiftAfter(Math.floor(this._EndTime / 60), this._EndTime % 60, endHour, endMinute, employee, shiftList);
					}

					this.addRowData(employee);
				}
				else {
					if (newStartTime < this._EndTime) {
						this.addShiftBefore(Math.floor(this._StartTime / 60), this._StartTime % 60, startHour, startMinute, this._RowDataString, shiftList);

						// CASE 3
						if (newEndTime <= this._EndTime) {
							this.addShiftAfter(endHour, endMinute, Math.floor(this._EndTime / 60), this._EndTime % 60, this._RowDataString, shiftList);
							this.setEndHour(endHour, endMinute);

						} // CASE 4
						else {
							this.addShiftAfter(Math.floor(this._EndTime / 60), this._EndTime % 60, endHour, endMinute, employee, shiftList);
						}

						this.addRowData(employee);
						this.setStartHour(startHour, startMinute);
					}
					else { //CASE 5
						this.addShiftAfter(startHour, startMinute, endHour, endMinute, employee, shiftList);
					}
				}
			}
		}

		public addShiftBefore(startHour: number, startMinute: number, endHour: number, endMinute: number, employee: string, shiftList: ShiftList): void {
			if (this._Prev) {
				this._Prev._Next = new Shift(startHour, startMinute, endHour, endMinute, employee);
				this._Prev = this._Prev._Next;
				this._Prev._Next = this;
			}
			else {
				shiftList._Head = new Shift(startHour, startMinute, endHour, endMinute, employee);
				this._Prev = shiftList._Head;
				shiftList._Head._Next = this;
			}

		}

		public addShiftAfter(startHour: number, startMinute: number, endHour: number, endMinute: number, employee: string, shiftList: ShiftList): void {
			if (this._Next) {	// let the next one handle it
				this._Next.addShift(startHour, startMinute, endHour, endMinute, employee, shiftList);
			}
			else {	// add a new shift after this one with just that employee
				this._Next = new Shift(startHour, startMinute, endHour, endMinute, employee);
			}
			this._Next._Prev = this;
		}

		public printShift(divContainer: HTMLDivElement, shiftColor: string): void {
			divContainer.innerHTML += `<span title="${this._StartTimeString} - ${this._EndTimeString}: ${this._RowDataString}">
								<div class="entry-info" style="top: ${this._Top}px; height: ${this._Size}px;
								background: ${shiftColor};"></div></span>`;

			if (this._Next) {
				this._Next.printShift(divContainer, shiftColor);
			}
		}

		/* SHIFT CHANGES */
		public setStartHour(startHour: number, startMinute: number): void {
			this._StartTime = startHour * 60 + startMinute;
			this._StartTimeString = this.timeToString(startHour) + ":" + this.timeToString(startMinute);
			this.computeVisuals();
		}

		public setEndHour(endHour: number, endMinute: number): void {
			this._EndTime = endHour * 60 + endMinute;
			this._EndTimeString = this.timeToString(endHour) + ":" + this.timeToString(endMinute);
			this.computeVisuals();
		}

		public addRowData(rowData: string): void {
			if (this._RowDataString.length > 0) {	// do we need this check?
				this._RowDataString += ", ";
			}
			this._RowDataString += rowData;
		}

		/* HELPER FUNCTIONS */
		public timeToString(time: number) {
			if (time < 10) {
				return "0" + time;
			}
			return time;
		}

		public computeVisuals() {
			this._Size = (this._EndTime - this._StartTime) * Config.PixelPerMinute;
			this._Top = this._StartTime * Config.PixelPerMinute;
		}
	}

	/* REAL ONE */

	const weekDays = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"];

	export class Category {
		private _ID: number;
		private _Name: string;
		private _Color: string;

		constructor(id: number, name: string, color: string) {
			this._ID = id;
			this._Name = name;
			this._Color = color;
		}

		public clear() {
			this._ID = -1;
			this._Name = "";
			this._Color = "#ffffff"
        }

		public get ID(): number {
			return this._ID;
		}

		public get Name(): string {
			return this._Name;
		}

		public get Color(): string {
			return this._Color;
		}

		public set ID(id: number) {
			this._ID = id;
		}

		public set Name(name: string) {
			this._Name = name;
		}

		public set Color(color: string) {
			this._Color = color;
		}

		public getContrastColor(): string {
			let hexColor = this._Color.replace("#", "");
			const r = parseInt(hexColor.substr(0, 2), 16);
			const g = parseInt(hexColor.substr(2, 2), 16);
			const b = parseInt(hexColor.substr(4, 2), 16);

			// Percieved luminance formula to determine if the color is light or dark
			const luminance = (0.299 * r + 0.587 * g + 0.114 * b);
			return (luminance > 128) ? "#000000" : "#ffffff";
		}
	}

	class CalendarEntry {
		private _StartTime: string;
		private _EndTime: string;
		private _Category: Category;
		private _Note: string;
		private _Memo: string;

		// inheritance?
		private _LunchBreakDuration: number;
		private _CheckInTime: string;
		private _CheckOutTime: string;

		constructor(startTime: string, endTime: string, lunchBreakDuration: number, note: string, checkInTime: string, checkOutTime: string, memo: string, catId: number, catName: string, catColor: string) {
			this._StartTime = startTime;
			this._EndTime = endTime;
			this._LunchBreakDuration = lunchBreakDuration;
			this._Note = note;
			this._CheckInTime = checkInTime;
			this._CheckOutTime = checkOutTime;
			this._Category = new Category(catId, catName, catColor)
			this._Memo = memo;
		}

		public clear() {
			this._StartTime = "00:00";
			this._EndTime = "00:00";
			this._LunchBreakDuration = 0;
			this._Category.clear();
        }

		public get StartTime(): string {
			return this._StartTime;
		}

		public get EndTime(): string {
			return this._EndTime;
		}

		public get LunchBreakDuration(): number {
			return this._LunchBreakDuration;
		}

		public get CheckInTime(): string {
			return this._CheckInTime;
		}

		public get CheckOutTime(): string {
			return this._CheckOutTime;
		}

		public get CatID(): number {
			return this._Category.ID;
		}

		public get CatName(): string {
			return this._Category.Name;
		}

		public get CatColor(): string {
			return this._Category.Color;
		}

		public get Memo(): string {
			return this._Memo;
		}

		public get Note(): string {
			return this._Note;
		}

		public set StartTime(startTime: string) {
			this._StartTime = startTime;
		}

		public set EndTime(startTime: string) {
			this._EndTime = startTime;
		}

		public set LunchBreakDuration(lunchBreakDuration: number) {
			this._LunchBreakDuration = lunchBreakDuration;
		}

		public set CheckInTime(checkInTime: string) {
			this._CheckInTime = checkInTime;
		}

		public set CheckOutTime(checkOutTime: string) {
			this._CheckOutTime = checkOutTime;
		}

		public set CatID(catID: number) {
			this._Category.ID = catID;
		}

		public set CatName(catName: string) {
			this._Category.Name = catName;
		}

		public set CatColor(catColor: string) {
			this._Category.Color = catColor;
		}

		public set Memo(memo: string) {
			this._Memo = memo;
		}

		public updateCellOnUpdate(cell: HTMLTableCellElement) {
			if (this._Category.ID != -1) {
				this.updateCellWithCategory(cell);
			}
			else {
				this.updateCellHoliday(cell);
            }
		}

		private updateCellWithCategory(cell: HTMLTableCellElement) {
			let cellHTML = `${this._StartTime.substring(0, 5)} - ${this._EndTime.substring(0, 5) }: ${this._Category.Name}`;
			if (this._LunchBreakDuration > 0) {
				cellHTML += `</br>LUNCH BREAK: ${this._LunchBreakDuration} min`;
			}
			cellHTML += `</br>${this._Note}`
			cell.innerHTML = cellHTML;
			cell.style.backgroundColor = this._Category.Color;
            cell.style.color = this._Category.getContrastColor();
		}

		private updateCellHoliday(cell: HTMLTableCellElement) {
			cell.innerHTML = `${this._StartTime} - ${this._EndTime}</br>${this._Note}`;
			cell.setAttribute('data-disabled', "true");
			cell.style.backgroundColor = "#bbbcbd";
        }

		public updateCellOnDelete(cell: HTMLTableCellElement) {
			cell.innerHTML = "";
			cell.style.backgroundColor = "#ffffff";
		}

		public Duration(showScheduledHours: boolean): number {
			let activityMinutes = 0;
			if (showScheduledHours) {
				let dateStart = new Date("01/01/2000 " + this._StartTime);
				let dateEnd = new Date("01/01/2000 " + this._EndTime);

				activityMinutes = (dateEnd.getHours() - dateStart.getHours()) * 60 + dateEnd.getMinutes() - dateStart.getMinutes();
				if (dateEnd < dateStart) {
					activityMinutes += 1440;
				}				
			} else {
				let dateStart = new Date("01/01/2000 " + this._CheckInTime);
				let dateEnd = new Date("01/01/2000 " + this._CheckOutTime);

				activityMinutes = (dateEnd.getHours() - dateStart.getHours()) * 60 + dateEnd.getMinutes() - dateStart.getMinutes();
				if (dateEnd < dateStart) {
					activityMinutes += 1440;
				}
			}

			if (activityMinutes > 0) {
				activityMinutes -= this._LunchBreakDuration;
			}
			return activityMinutes / 60;
		}

		public writeCSVData(rowData: string[], showScheduledHours: boolean) {
			if (this._Category.ID != -1) {
				rowData.push(CSVUtils.wrap(this.Duration(showScheduledHours)));
			} else {
				rowData.push(CSVUtils.sanitize(this._Note));
            }
        }
	}

	export class RowData {
		private readonly _ID: number;
		private readonly _RowID: number;
		private _HeaderCell: HTMLTableHeaderCellElement | null;
		private _Entries: Array<CalendarEntry | null>;
		private _Active: boolean;

		// inheritance?
		private _FullName: string;
		public _TotalMinutes: number;
		public _DisplayType: string;
		public _MinutesInMeetings: number;

		constructor(id: number, rowId: number, firstName: string, lastName: string, fatherInitial: string, minutes: number, minutesInMeetings: number, daysInMonth: number, displayType: string, active: boolean) {
			this._HeaderCell = null;
			this._ID = id;
			this._RowID = rowId;
			this._FullName = firstName + " " + fatherInitial + " " + lastName;
			this._TotalMinutes = minutes - minutesInMeetings;
			this._Entries = new Array<CalendarEntry | null>(daysInMonth);
			this._Active = active;

			this._DisplayType = displayType;
			this._MinutesInMeetings = minutesInMeetings;
		}

		public get ID() {
			return this._ID;
		}

		public get FullName() {
			return this._FullName;
		}

		public get Row() {
			return this._RowID;
		}

		public get Active(): boolean {
			return this._Active;
		}

		public set Active(active: boolean) {
			this._Active = active;
		}

		/*** HEADER CELL ***/
		public setHeaderCell(headerCell: HTMLTableHeaderCellElement) {
			this._HeaderCell = headerCell;
			this.updateHeaderCell();
		}

		public updateHeaderCell() {
			if (this._HeaderCell && this._Active) {
				let htmlText = `${this._FullName}`;
				if (this._DisplayType == "true" || this._DisplayType == "owner") {
					htmlText += `</br>${Math.floor(this._TotalMinutes / 60)}:${this._TotalMinutes % 60}</br>
								Meetings: ${Math.floor(this._MinutesInMeetings / 60)}H:${this._MinutesInMeetings % 60}m`
				}
				this._HeaderCell.innerHTML = htmlText;
				this._HeaderCell.setAttribute('user-header', "true");

				if (this._DisplayType == "owner") {
					this._HeaderCell.style.backgroundColor = "#14110E";
                }
			}
		}

		/*** ENTRIES ***/
		public createEntry(day: number, cell: HTMLTableCellElement | null, startTime: string, endTime: string, lunchBreakDuration: number, note: string, checkInTime: string, checkOutTime: string, memo: string, catID: number = -1,  catName: string = "", catColor: string = "#ffffff") {
			let dayIndex = day - 1;
			if (dayIndex < this._Entries.length) {
				let newEntry = new CalendarEntry(startTime, endTime, lunchBreakDuration, note, checkInTime, checkOutTime, memo, catID, catName, catColor);
				this._Entries[dayIndex] = newEntry;
				if (cell) {
					newEntry.updateCellOnUpdate(cell);
				}

				this._TotalMinutes = this._TotalMinutes - this.datesToMinutes(startTime, endTime) + Number(lunchBreakDuration);
				this.updateHeaderCell();
			}
		}

		public getEntry(day: number) {
			let dayIndex = day - 1;
			if (dayIndex < this._Entries.length) {
				return this._Entries[dayIndex];
			}
			return null;
		}

		public updateEntry(day: number, cell: HTMLTableCellElement, startTime: string, endTime: string, lunchBreakDuration: number, checkInTime: string, checkOutTime: string, memo: string, catId: number = -1, catName: string = "", catColor: string = "#ffffff") {
			let dayIndex = day - 1;
			if (dayIndex < this._Entries.length) {
				let entry = this._Entries[dayIndex];
				if (entry) {
					this._TotalMinutes = this._TotalMinutes + Number(this.datesToMinutes(entry.StartTime, entry.EndTime)) - entry.LunchBreakDuration;

					entry.StartTime = startTime;
					entry.EndTime = endTime;
					entry.LunchBreakDuration = lunchBreakDuration;
					entry.CheckInTime = checkInTime;
					entry.CheckOutTime = checkOutTime;
					entry.Memo = memo;
					entry.CatID = catId;
					entry.CatName = catName;
					entry.CatColor = catColor;
					entry.updateCellOnUpdate(cell);

					this._TotalMinutes = this._TotalMinutes - this.datesToMinutes(startTime, endTime) + Number(lunchBreakDuration);
					this.updateHeaderCell();
				}
			}
		}

		public deleteEntry(day: number, cell: HTMLTableCellElement): void {
			let dayIndex = day - 1;
			if (dayIndex < this._Entries.length) {
				let entry = this._Entries[dayIndex];
				if (entry) {
					this._TotalMinutes = this._TotalMinutes + Number(this.datesToMinutes(entry.StartTime, entry.EndTime)) - entry.LunchBreakDuration;

					entry.updateCellOnDelete(cell);
					this._Entries[dayIndex] = null;

					this.updateHeaderCell();
				}
			}
		}

		public populateData(table: HTMLTableElement, currentDate: Date, noWeeksDisplayed: number, displayedMonth: number) {
			for (let day = 1; day < weekDays.length * noWeeksDisplayed + 1; day++) {
				if (currentDate.getMonth() == displayedMonth) {
					let tableCell = table.rows[this._RowID].cells[day];
					let entry = this._Entries[currentDate.getDate()-1];

					if (tableCell && entry) {
						entry.updateCellOnUpdate(tableCell);
					}
				}
				currentDate.setDate(currentDate.getDate() + 1);
			}
		}

		/*** HELPERS ***/
		public datesToMinutes(startTime: string, endTime: string): number {
			let dateStart = new Date("01/01/2000 " + startTime);
			let dateEnd = new Date("01/01/2000 " + endTime);

			let activityMinutes = (dateEnd.getHours() - dateStart.getHours()) * 60 + dateEnd.getMinutes() - dateStart.getMinutes();
			if (dateEnd < dateStart) {
				activityMinutes += 1440;
			}
			return activityMinutes;
		}

		public writeCSVData(rowData: string[], daysInMonth: number, showScheduledHours: boolean) {
			rowData.push(CSVUtils.sanitize(this._FullName));
			for (let day = 1; day <= daysInMonth; day++) {
				let entry = this._Entries[day-1]
				if (entry) {
					entry.writeCSVData(rowData, showScheduledHours);
				} else {
					rowData.push("0");
                }
			}
        }
	}

	export class CalendarHandler {
		private readonly _TableName: string;
		private readonly _Table: HTMLTableElement;
		private readonly _DatePicker: HTMLInputElement;

		private readonly _ConstructCallback: () => void;
		private _LunchBreakDuration: number;
		private _RowPopulatingOperation: Data.DBGetOperations;

		private _HoursTableName: string;
		private _HoursTable: HTMLTableElement | null;

		private _NoWeeksDisplayed: number;
		private _StartDate: Date;
		private _SetMonth: number;

		private _DataHandler: Data.DataQuerryReader | null;
		private _CellDataHandler: Data.DataQuerryReader | null;
		private _RowDataArray: Array<RowData>;
		private _CategoryMap: Map<number, Category>;

		private _PrevDateButton: HTMLButtonElement | null;
		private _NextDateButton: HTMLButtonElement | null;
		private _NoWeeksPicker: HTMLSelectElement | null;

		private _storedCallbackDate: Date | null;
		private _storedCallbackRowData: RowData | null;
		private _storedCallbackCell: HTMLTableCellElement | null;

		constructor(tableName: string, datePickerName: string, lunchBreakDuration: number, rowPopulatingOperation: Data.DBGetOperations, categoryData: Data.DataQuerryReader | null, constructCallback: () => void) {
			// HTML elements
			this._TableName = tableName;
			this._Table = document.getElementById(tableName) as HTMLTableElement;
			this._DatePicker = document.getElementById(datePickerName) as HTMLInputElement;

			// Lunch Break Data
			this._ConstructCallback = constructCallback;
			this._LunchBreakDuration = Config.DefaultLunchBreakDuration;
			this._RowPopulatingOperation = rowPopulatingOperation;

			// HTML hours elements
			this._HoursTableName = "";
			this._HoursTable = null;

			// Internal variables
			this._NoWeeksDisplayed = 1;
			this._StartDate = new Date();
			this._SetMonth = -1;

			// Data variables
			this._DataHandler = null;
			this._CellDataHandler = null;
			this._RowDataArray = [];

			this._CategoryMap = new Map<number, Category>();
			if (categoryData) {
				for (let iter = new Data.DataIterator(categoryData.begin()); iter.end(); iter.next()) {
					const roleID = parseInt(iter.value("ID"));
					this._CategoryMap.set(roleID, new Category(roleID, iter.value("roleName"), iter.value("roleColor")));
				}
			}

			// Controls
			this._PrevDateButton = null;
			this._NextDateButton = null;
			this._NoWeeksPicker = null;

			// Callback storage
			this._storedCallbackDate = null;
			this._storedCallbackRowData = null;
			this._storedCallbackCell = null;

			// Callback: create the calendar when a date is selected using the date picker
			if (rowPopulatingOperation != Data.DBGetOperations.None) {
				let self = this;
				if (self._DatePicker) {
					self._DatePicker.addEventListener('change', function (event) {
						const locationId = (document.getElementById("locationSelector") as HTMLSelectElement)?.value;
						self.initialize(locationId, lunchBreakDuration, self._DatePicker.valueAsDate);
					});

					const initialLocationId = (document.getElementById("locationSelector") as HTMLSelectElement)?.value;
					const currentDate: Date = new Date();
					self.initialize(initialLocationId, lunchBreakDuration, currentDate);
				}
			}
		}

		public initialize(locationId: string, lunchBreakDuration: number, selectedDate: Date | null) {
			this._LunchBreakDuration = lunchBreakDuration;
			if (selectedDate) {
				let self = this;
				this._DataHandler = new Data.DataQuerryReader(this._RowPopulatingOperation, `year=${selectedDate?.getFullYear()}&month=${String(selectedDate?.getMonth()).padStart(2, '0')}`, function () {
					self._CellDataHandler = new Data.DataQuerryReader(Data.DBGetOperations.CalendarEntries, `monthString=${selectedDate?.getFullYear()}${String(selectedDate?.getMonth()).padStart(2, '0')}&locationId=${locationId}`, function () {
						self.initializeStartDate(selectedDate);
						self.initializeCalendarData();
						self.buildCalendar();
						self._ConstructCallback();
					});
				});
			}
		} 

		public getDateString() : string {
			const year = this._StartDate.getFullYear().toString();
			const month = this._StartDate.getMonth();

			if (month < 10)
				return year + "0" + month.toString();
			else
				return year + month.toString();
		}

		/*** CALENDAR BUILDING METHODS ***/
		private initializeCalendarData() {
			if (this._DataHandler && this._DataHandler.length > 0) {
				for (let entryNo = 0; entryNo < this._DataHandler.length; entryNo++) {
					const entry = this._DataHandler.entry(entryNo);
					this._RowDataArray[entryNo] = new RowData(parseInt(entry.value("ID")), entryNo + 1, entry.value("firstName"), entry.value("lastName"), entry.value("fatherInitial"),
						parseInt(entry.value("workHours")), parseInt(entry.value("totalMeetingsDuration")), this.daysInMonth(), entry.value("displayType"), entry.value("active") == "true");
					this.initializeRowData(this._RowDataArray[entryNo]);
				}
			}
		}

		private initializeRowData(rowData: RowData) {
			if (this._CellDataHandler) {
				for (let entryNo = 0; entryNo < this._CellDataHandler.length; entryNo++) {
					const entry = this._CellDataHandler.entry(entryNo);
					if (rowData.ID == parseInt(entry.value("userID"))) {
						rowData.Active = true;		// make rows active even if user is inactive for historical purpose
						const category = this._CategoryMap.get(parseInt(entry.value("roleID")));
						if (category) {
							rowData.createEntry(parseInt(entry.value("selectedDay")), null,
								entry.value("startTime"), entry.value("endTime"), parseInt(entry.value("lunchBreakDuration")),
								entry.value("entryNote"), entry.value("checkInTime"), entry.value("checkOutTime"), entry.value("shiftMemo"),
								category.ID, category.Name, category.Color);
						}
						else {
							rowData.createEntry(parseInt(entry.value("selectedDay")), null,
								entry.value("startTime"), entry.value("endTime"), parseInt(entry.value("lunchBreakDuration")),
								entry.value("entryNote"), entry.value("checkInTime"), entry.value("checkOutTime"), entry.value("shiftMemo"));
						}
                    }
				}
            }
        }

		/*** CALENDAR BUILDING METHODS ***/
		private buildCalendar() {
			if (this._Table && this._DataHandler && this._DataHandler.length > 0) {
				this.clearCalendar();
				this.buildCalendarHeader();
				this.buildWeeksPickerControl();
				this.buildCalendarTable(this._DataHandler);
				this.buildNavigationControls(this._DataHandler.length + 1);
				this.populateCalendarData();
			}
		}

		// Clear the table, callbacks and controls before reacreating the calendar
		private clearCalendar() {
			if (this._PrevDateButton) {
				this._PrevDateButton.parentNode?.removeChild(this._PrevDateButton);
				this._PrevDateButton = null;
			}

			if (this._NextDateButton) {
				this._NextDateButton.parentNode?.removeChild(this._NextDateButton);
				this._NextDateButton = null;
			}

			if (this._NoWeeksPicker) {
				this._NoWeeksPicker.parentNode?.removeChild(this._NoWeeksPicker);
				this._NoWeeksPicker = null;
			}

			while (this._Table.rows.length > 0) {
				this._Table.deleteRow(this._Table.rows.length - 1);
			}
		}

		private buildCalendarHeader() {
			const headerRow = this._Table.insertRow(0) as HTMLTableRowElement;

			let currentDate = this.getMonday();
			for (let colNo = 0; colNo < weekDays.length * this._NoWeeksDisplayed; colNo++) {
				const colHead = document.createElement("th");

				let headedText = weekDays[colNo % weekDays.length];
				if (currentDate.getMonth() == this._SetMonth) {
					headedText += "</br>" + String(currentDate.getDate()).padStart(2, '0') + "-" +
						String(currentDate.getMonth() + 1).padStart(2, '0') + "-" +
						currentDate.getFullYear();
				}
				colHead.innerHTML = headedText;
				headerRow.appendChild(colHead);
				currentDate.setDate(currentDate.getDate() + 1);
			}
		}

		private buildWeeksPickerControl() {
			// Create the control
			const controlCell = document.createElement("th");
			this._Table.rows[0].insertBefore(controlCell, this._Table.rows[0].cells[0]);

			this._NoWeeksPicker = document.createElement('select');
			controlCell.appendChild(this._NoWeeksPicker);

			// Populate the control
			for (let i = 1; i <= this.weeksInMonth(); i++) {
				const option = document.createElement('option');
				option.value = `${i}`;
				option.text = `${i}`;
				this._NoWeeksPicker.appendChild(option);
			}
			this._NoWeeksPicker.value = `${this._NoWeeksDisplayed}`;

			// Set the control callback
			let self = this;
			this._NoWeeksPicker.addEventListener('change', function (event) {
				if (self._NoWeeksPicker) {
					self._NoWeeksDisplayed = parseInt(self._NoWeeksPicker.value);
					self._StartDate.setDate(1);
					self._DatePicker.valueAsDate = self._StartDate;
					self.buildCalendar();
				}
			});
        }

		private buildCalendarTable(dataHandler: Data.DataQuerryReader) {
			let curTableRow = 1;
			for (let rowNo = 0; rowNo < dataHandler.length; rowNo++) {
				if (this._RowDataArray[rowNo].Active) {
					const tableRow = this._Table.insertRow(curTableRow) as HTMLTableRowElement;

					const rowHead = document.createElement("th");
					tableRow.appendChild(rowHead);
					this._RowDataArray[rowNo].setHeaderCell(rowHead);

					let currentDate = this.getMonday();
					for (let colNo = 1; colNo < weekDays.length * this._NoWeeksDisplayed + 1; colNo++) {

						if (currentDate.getMonth() != this._SetMonth) {
							let tableCell = document.createElement("th");
							tableCell.style.backgroundColor = "#8f8f8f";
							tableRow.appendChild(tableCell);
						}
						else {
							tableRow.insertCell(colNo);
						}	
						currentDate.setDate(currentDate.getDate() + 1);
					}
					curTableRow++;
				}
			}
		}

		private buildNavigationControls(rowspan: number) {
			// PREV date control creation
			const previousDateCell = document.createElement("th");
			previousDateCell.rowSpan = rowspan;
			previousDateCell.className = "calendar_nav";
			this._Table.rows[0].insertBefore(previousDateCell, this._Table.rows[0].cells[0]);

			this._PrevDateButton = document.createElement('button');
			this._PrevDateButton.textContent = 'Prev';
			previousDateCell.appendChild(this._PrevDateButton);

			// PREV date control callback
			let self = this;
			this._PrevDateButton.addEventListener("click", function (event) {
				self._StartDate = new Date(self.getMonday());
				if (self._StartDate.getDate() - weekDays.length < 1) {
					self._StartDate.setDate(1);
				}
				else {
					self._StartDate.setDate(self._StartDate.getDate() - weekDays.length);
				}
				self._DatePicker.valueAsDate = self._StartDate;
				self.buildCalendar();
			});

			// NEXT date control creation
			const nextDateCell = document.createElement("th");
			nextDateCell.rowSpan = rowspan;
			nextDateCell.className = "calendar_nav";
			this._Table.rows[0].appendChild(nextDateCell);

			this._NextDateButton = document.createElement('button');
			this._NextDateButton.textContent = 'Next';
			nextDateCell.appendChild(this._NextDateButton);

			// NEXT date control callback
			this._NextDateButton.addEventListener("click", function () {
				self._StartDate = new Date(self.getMonday());
				self._StartDate.setDate(self._StartDate.getDate() + weekDays.length);
				self._DatePicker.valueAsDate = self._StartDate;
				self.buildCalendar();
			});

			// Enable or disable navigation controls
			self.handleNavigationControls();
        }

		// Enable or disable navigation controls
		private handleNavigationControls() {
			if (this._PrevDateButton && this._NextDateButton) {
				this._PrevDateButton.disabled = true;
				this._NextDateButton.disabled = true;

				// Enable PREV date control if the previous week contains at least one day in the selected
				let prevSundayDate = new Date(this.getMonday());
				prevSundayDate.setDate(prevSundayDate.getDate() - 1);
				if (prevSundayDate.getMonth() == this._SetMonth) {
					this._PrevDateButton.disabled = false;
				}

				// Enable NEXT date control if the next week contains at least one day in the selected
				let nextMondayDate = new Date(this.getMonday());
				nextMondayDate.setDate(nextMondayDate.getDate() + weekDays.length * this._NoWeeksDisplayed);
				if (nextMondayDate.getMonth() == this._SetMonth) {
					this._NextDateButton.disabled = false;
				}
            }
        }

		// Set the correct start date on month selection
		private initializeStartDate(date: Date) {
			this._StartDate = date;
			this._StartDate.setDate(1);
			this._SetMonth = this._StartDate.getMonth();

			this._StartDate.setHours(12);
			this._StartDate.setMinutes(0);
			this._StartDate.setSeconds(0);

			this._DatePicker.valueAsDate = this._StartDate;
		}

		private populateCalendarData() {
			for (let entryNo = 0; entryNo < this._RowDataArray.length; entryNo++) {
				if (this._RowDataArray[entryNo].Active) {
					this._RowDataArray[entryNo].populateData(this._Table, this.getMonday(), this._NoWeeksDisplayed, this._SetMonth);
				}
			}
        }

		/*** HOUR TABLE ***/
		public setHoursTable(tableName: string) {
			this._HoursTableName = tableName;
			this._HoursTable = document.getElementById(tableName) as HTMLTableElement;
		}

		public buildHoursTable(categoryString: string) {
			if (this._HoursTable) {
				this._HoursTable.innerHTML = "";
				this.buildHoursTableWithCategories(categoryString);
				this.populateHoursTableWithCategories();
			}
		}

		private buildHoursTableWithCategories(categoryString: string = "Category") {
			if (this._HoursTable) {
				const dayHeaderRow = this._HoursTable.insertRow(0) as HTMLTableRowElement;
				//dayHeaderRow.insertCell(0).innerHTML = "Date";

				const categoryHeaderRow = this._HoursTable.insertRow(1) as HTMLTableRowElement;
				//categoryHeaderRow.insertCell(0).innerHTML = categoryString;

				const bodyRow = this._HoursTable.insertRow(2) as HTMLTableRowElement;
				const bodyCellHeight = `${24 * 60 * Config.PixelPerMinute}px`;	// ability to choose hours?
				/*let bodyRowHeader = bodyRow.insertCell(0);
				bodyRowHeader.innerHTML = "00:00 - 24:00";
				bodyRowHeader.style.height = bodyCellHeight;*/

				let currentDate = this.getMonday();
				let colNo = 0;
				for (let calendarDay = 0; calendarDay < weekDays.length * this._NoWeeksDisplayed; calendarDay++) {

					let dayHeaderCell = document.createElement('th');
					dayHeaderRow.appendChild(dayHeaderCell);
					let headedText = weekDays[calendarDay % weekDays.length];

					if (currentDate.getMonth() == this._SetMonth) {
						headedText += "</br>" + String(currentDate.getDate()).padStart(2, '0') + "-" +
							String(currentDate.getMonth() + 1).padStart(2, '0') + "-" +
							currentDate.getFullYear();

						this._CategoryMap.forEach(function (category, key) {
							let categoryHeaderCell = categoryHeaderRow.insertCell(colNo);
							categoryHeaderCell.innerHTML = category.Name;
							categoryHeaderCell.style.backgroundColor = category.Color;
							categoryHeaderCell.style.color = category.getContrastColor();	

							let bodyRowCell = bodyRow.insertCell(colNo);
							bodyRowCell.style.height = bodyCellHeight;
							bodyRowCell.innerHTML = `<div id="ht_${currentDate.getDate()}_${category.ID}" class="day-container"></div>`;
							colNo++;
						});
						dayHeaderCell.colSpan = this._CategoryMap.size;
					}
					else {
						categoryHeaderRow.insertCell(colNo);
						let bodyRowCell = bodyRow.insertCell(colNo);
						bodyRowCell.style.backgroundColor = "gray";
						colNo++;
					}
					dayHeaderCell.innerHTML = headedText;
					
					currentDate.setDate(currentDate.getDate() + 1);
				}
			}
		}

		private populateHoursTableWithCategories() {
			
			let currentDate = this.getMonday();
			let shiftIndex = 1;
			for (let calendarDay = 1; calendarDay <= weekDays.length * this._NoWeeksDisplayed; calendarDay++) {
				if (currentDate.getMonth() == this._SetMonth) {
					let self = this;
					this._CategoryMap.forEach(function (category, key) {
						let shiftList = new ShiftList(category.Color);

						for (let rowIndex = 0; rowIndex < self._RowDataArray.length; rowIndex++) {
							let rowData = self._RowDataArray[rowIndex];
							let entry = rowData.getEntry(currentDate.getDate());
							if (entry) {
								if (category.ID == entry.CatID) {
									if (entry.StartTime < entry.EndTime && entry.EndTime != "00:00:00") {
										let dateStart = new Date("01/01/2000 " + entry.StartTime);
										let dateEnd = new Date("01/01/2000 " + entry.EndTime);
										shiftList.addShift(dateStart.getHours(), dateStart.getMinutes(), dateEnd.getHours(), dateEnd.getMinutes(), rowData.FullName);
									}
									else {
										let dateStart = new Date("01/01/2000 " + entry.StartTime);
										shiftList.addShift(dateStart.getHours(), dateStart.getMinutes(), 24, 0, rowData.FullName);
                                    }
								}
							}

							let prevEntry = currentDate.getDate() > 1 ? rowData.getEntry(currentDate.getDate() - 1) : null;
							if (prevEntry) {
								if (category.ID == prevEntry.CatID) {
									if (prevEntry.StartTime > prevEntry.EndTime && prevEntry.EndTime != "00:00:00") {
										let dateEnd = new Date("01/01/2000 " + prevEntry.EndTime);
										shiftList.addShift(0, 0, dateEnd.getHours(), dateEnd.getMinutes(), rowData.FullName);
									}
								}
							}
						}

						let divContainer = document.getElementById(`ht_${currentDate.getDate()}_${category.ID}`) as HTMLDivElement;
						if (divContainer) {
							shiftList.printShift(divContainer);
						}
					});
				}
				currentDate.setDate(currentDate.getDate() + 1);
			}
		}

		/*** HELPER METHODS ***/
		private getMonday(): Date {
			let mondayDate = new Date(this._StartDate);
			if (mondayDate.getDay() == 0) {
				mondayDate.setDate(mondayDate.getDate() - 6);
			}
			else {
				// Tuesday - Saturday
				if (mondayDate.getDay() > 1) {
					mondayDate.setDate(mondayDate.getDate() - (mondayDate.getDay() - 1));
				}
			}
			return mondayDate;
		}

		private weeksInMonth(): number {
			return Math.ceil((new Date(this._StartDate.getFullYear(), this._StartDate.getMonth(), 1).getDay() + this.daysInMonth()) / 7);
		}

		private daysInMonth(): number {
			return new Date(this._StartDate.getFullYear(), this._StartDate.getMonth() + 1, 0).getDate();
		}

		public exportCSV(showScheduledHours: boolean) {
			let csvContent = 'data:text/csv;charset=utf-8,';
			const daysInMonth = this.daysInMonth();

			const headData: string[] = [];
			headData.push("Name");
			for (let day = 1; day <= daysInMonth; day++) {
				headData.push(`${day}` || '');
			}
			csvContent += headData.join(',') + '\n';

			for (let row = 0; row < this._RowDataArray.length; row++) {
				if (this._RowDataArray[row].Active) {
					const rowData: string[] = [];
					this._RowDataArray[row].writeCSVData(rowData, daysInMonth, showScheduledHours);
					csvContent += rowData.join(',') + '\n';
				}
			}

			const encodedUri = encodeURI(csvContent);
			const csvLink = document.createElement('a');
			csvLink.setAttribute('href', encodedUri);
			if (showScheduledHours) {
				csvLink.setAttribute('download', "scheduled_data.csv");
			}
			else {
				csvLink.setAttribute('download', "checkin_data.csv");
            }
			document.body.appendChild(csvLink);
			csvLink.click();
			document.body.removeChild(csvLink);
		}

		/*** PUBLIC METHODS ***/
		public setEntryCallback(entryCallback: (selectedDate: Date, rowData: RowData, calendarEntry: CalendarEntry | null) => void) {
			if (this._Table) {
				let self = this;
				this._Table.addEventListener("click", function (event) {
					const clickedCell = event.target as HTMLTableCellElement;

					if (clickedCell.tagName === "TD") {
						const row = clickedCell.parentElement as HTMLTableRowElement;
						const columnIndex = Array.from(row.cells).indexOf(clickedCell) - 1;

						let rowData = self._RowDataArray[row.rowIndex - 1];
						let selectedDate = new Date(self.getMonday());
						selectedDate.setDate(selectedDate.getDate() + columnIndex);

						entryCallback(selectedDate, rowData, rowData.getEntry(selectedDate.getDate()));
					}
				});
			}
		}

		public setEntryCallbackWithDataStorage(entryCallback: (date: Date, rowData: RowData, calendarEntry: CalendarEntry | null) => void, userCallback: (rowData: RowData) => void) {
			if (this._Table) {
				let self = this;
				this._Table.addEventListener("click", function (event) {
					const clickedCell = event.target as HTMLTableCellElement;

					if (clickedCell.tagName === "TD" && clickedCell.getAttribute('data-disabled') === null) {
						const row = clickedCell.parentElement as HTMLTableRowElement;
						const columnIndex = Array.from(row.cells).indexOf(clickedCell) - 1;

						let rowData = self._RowDataArray[row.rowIndex - 1];
						let selectedDate = new Date(self.getMonday());
						selectedDate.setDate(selectedDate.getDate() + columnIndex);

						self._storedCallbackDate = selectedDate;
						self._storedCallbackRowData = rowData;
						self._storedCallbackCell = clickedCell;						
						entryCallback(selectedDate, rowData, rowData.getEntry(selectedDate.getDate()));
					}else if (clickedCell.tagName === "TH" && clickedCell.getAttribute('user-header') === "true") {
						const row = clickedCell.parentElement as HTMLTableRowElement;
						let rowData = self._RowDataArray[row.rowIndex - 1];
						self._storedCallbackRowData = rowData;
						userCallback(rowData);
					}
				});
			}
		}

		public createCallbackEntry(startTime: string, endTime: string, hasLunchBreak: boolean, checkInTime: string, checkOutTime: string, memo: string, catId: number) {
			if (this._storedCallbackDate && this._storedCallbackRowData && this._storedCallbackCell) {
				const lunchBreakDuration = hasLunchBreak ? this._LunchBreakDuration : 0;
				const category = this._CategoryMap.get(catId);
				if (category) {
					this._storedCallbackRowData.createEntry(this._storedCallbackDate.getDate(), this._storedCallbackCell,
						startTime, endTime, lunchBreakDuration, "", checkInTime, checkOutTime, memo, category.ID, category.Name, category.Color);
				}
				else {
					this._storedCallbackRowData.createEntry(this._storedCallbackDate.getDate(), this._storedCallbackCell,
						startTime, endTime, lunchBreakDuration, "", checkInTime, checkOutTime, memo);
				}	
			}
		}

		public createTemplatedEntry(startTime: string, endTime: string, hasLunchBreak: boolean, catId: number, weekdays: Array<boolean>, override: boolean) {
			if (this._storedCallbackRowData) {
				const lunchBreakDuration = hasLunchBreak ? this._LunchBreakDuration : 0;
				const category = this._CategoryMap.get(catId);

				let weekdayIndex = new Date(this._StartDate.getFullYear(), this._SetMonth, 1).getDay();
				weekdayIndex--;
				weekdayIndex = weekdayIndex < 0 ? 6 : weekdayIndex;
				const numDaysInMonth = new Date(this._StartDate.getFullYear(), this._SetMonth + 1, 0).getDate();
				
				for (let day = 0; day < numDaysInMonth; day++) {
					if (weekdays[weekdayIndex]) {
						if (!this._storedCallbackRowData.getEntry(day + 1) || (override && this._storedCallbackRowData.getEntry(day + 1)?.Note === '')) {
							if (category) {
								this._storedCallbackRowData.createEntry(day + 1, null,
									startTime, endTime, lunchBreakDuration, "", "", "", "", category.ID, category.Name, category.Color);
							}
							else {
								this._storedCallbackRowData.createEntry(day + 1, null,
									startTime, endTime, lunchBreakDuration, "", "", "", "");
							}
						}
					}
					weekdayIndex = weekdayIndex === 6 ? 0 : weekdayIndex + 1;
				}
				this.buildCalendar();
			}
		}

		public updateCallbackEntry(startTime: string, endTime: string, hasLunchBreak: boolean, checkInTime: string, checkOutTime: string, memo: string, catId: number) {
			if (this._storedCallbackDate && this._storedCallbackRowData && this._storedCallbackCell) {

				const lunchBreakDuration = hasLunchBreak ? this._LunchBreakDuration : 0;
				const category = this._CategoryMap.get(catId);
				if (category) {
					this._storedCallbackRowData.updateEntry(this._storedCallbackDate.getDate(), this._storedCallbackCell,
						startTime, endTime, lunchBreakDuration, checkInTime, checkOutTime, memo, category.ID, category.Name, category.Color);
				}
				else {
					this._storedCallbackRowData.updateEntry(this._storedCallbackDate.getDate(), this._storedCallbackCell,
						 startTime, endTime, lunchBreakDuration, checkInTime, checkOutTime, memo);
				}
            }
		}

		public deleteCallbackEntry() {
			if (this._storedCallbackDate && this._storedCallbackRowData && this._storedCallbackCell) {
				this._storedCallbackRowData.deleteEntry(this._storedCallbackDate.getDate(), this._storedCallbackCell);
			}
        }

		public clearCallbackStorage() {
			this._storedCallbackDate = null;
			this._storedCallbackRowData = null;
			this._storedCallbackCell = null;
		}

		public getCallbackDate() {
			return this._storedCallbackDate;
		}

		public getCallbackRowData() {
			return this._storedCallbackRowData;
		}

		public get LunchBreakDuration() {
			return this._LunchBreakDuration;
        }
	}
}