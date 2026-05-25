
namespace DOMHandlers {

    export class TableHandler {
        private readonly _TableName: string;
        private readonly _Table: HTMLTableElement;
        private _DataHandler: Data.DataQuerryReader | null;
        private _Header: Array<string>;
        private _ShownData: Array<string>;

        private _ConstructCallback: () => void;
        private _NumRows: number;
        private _NumCols: number;

        private _storedCallbackData: Data.DataIterator | null;
        private _storedCallbackCell: HTMLTableCellElement | null;
        private _storedCallbackRow: HTMLTableRowElement | null;

        constructor(tableName: string, handledData: Data.DBGetOperations, queryData: string, constructCallback: () => void, ...shownData: string[]) {

            this._TableName = tableName;
            this._Table = document.getElementById(tableName) as HTMLTableElement;
            this._DataHandler = null;
            this._ConstructCallback = constructCallback;
            this._Header = [];
            this._NumCols = shownData.length;
            this._NumRows = 0;

            this._storedCallbackData = null;
            this._storedCallbackCell = null;
            this._storedCallbackRow = null;

            this._ShownData = [];
            for (let headIndex = 0; headIndex < shownData.length; headIndex++) {
                this._ShownData.push(shownData[headIndex]);
            }

            if (handledData != Data.DBGetOperations.None) {
                let self = this;
                this._DataHandler = new Data.DataQuerryReader(handledData, queryData, function () {

                    const dataCols = self._DataHandler?.width as number;
                    self._NumCols = self._NumCols == 0 ? dataCols : self._NumCols;
                    self._NumRows = self._DataHandler?.length as number;

                    self.buildTable();
                });
            }
            else {
                this.buildTable();
            }
        }

        private buildTable(): void {
            if (this._Table) {
                this.clearTable();

                if (this._DataHandler) {
                    for (let rowNo = 0; rowNo < this._DataHandler.length; rowNo++) {

                        const tableRow = this._Table.insertRow(rowNo) as HTMLTableRowElement;
                        if (this._ShownData.length > 0) {
                            for (let colNo = 0; colNo < this._ShownData.length; colNo++) {
                                let tableCell = tableRow.insertCell(colNo);
                                const cellValue = this._DataHandler.entry(rowNo).value(this._ShownData[colNo]);

                                tableCell.textContent = cellValue;
                                tableCell.setAttribute("data-assoc", rowNo.toString());
                            }
                        } else {
                            for (let colNo = 0; colNo < this._DataHandler.width; colNo++) {
                                let tableCell = tableRow.insertCell(colNo);
                                tableCell.textContent = colNo < this._DataHandler.width ? this._DataHandler.entry(rowNo).value(colNo) : "";
                                tableCell.setAttribute("data-assoc", rowNo.toString());
                            }
                        }
                    }
                }
                this._ConstructCallback();
            }
        }

        private clearTable() {
            while (this._Table.rows.length > 0) {
                this._Table.deleteRow(this._Table.rows.length - 1);
            }
        }

        public setHeader(...headers: string[]) {
            if (this._Table) {
                for (let headIndex = 0; headIndex < headers.length; headIndex++) {
                    this._Header.push(headers[headIndex]);
                }

                const headRow = this._Table.insertRow(0) as HTMLTableRowElement;
                for (let colNo = 0; colNo < this._NumCols; colNo++) {
                    const tableHead = document.createElement("th");
                    tableHead.textContent = colNo < headers.length ? headers[colNo] : "";
                    headRow.appendChild(tableHead);
                }
            }
        }

        public setRowCallback(rowCallback: (rowIndex: number, callbackData: Data.DataIterator | null, row: HTMLTableRowElement) => void) {
            if (this._Table) {
                let self = this;
                this._Table.addEventListener("click", function (event) {
                    const clickedCell = event.target as HTMLTableCellElement;

                    if (clickedCell.tagName === "TD") {
                        const row = clickedCell.parentElement as HTMLTableRowElement;

                        const assocData = clickedCell.getAttribute("data-assoc");
                        if (assocData) {
                            const rowData = self._DataHandler?.entry(parseInt(assocData));
                            if (rowData) {
                                self._storedCallbackData = rowData;
                                self._storedCallbackRow = row;
                                rowCallback(row.rowIndex, self._storedCallbackData, row);
                                return;
                            }
                        }
                        rowCallback(row.rowIndex, null, row);
                    }
                });
            }
        }

        public setCellCallback(cellCallback: (rowIndex: number, columnIndex: number, data: Data.DataIterator | null, cellElement: HTMLTableCellElement) => void ) {
            if (this._Table) {
                let self = this;
                this._Table.addEventListener("click", function (event) {
                    const clickedCell = event.target as HTMLTableCellElement;

                    if (clickedCell.tagName === "TD") {
                        const row = clickedCell.parentElement as HTMLTableRowElement;
                        const column = Array.from(row.cells).indexOf(clickedCell);

                        const assocData = clickedCell.getAttribute("data-assoc");
                        if (assocData) {
                            const rowData = self._DataHandler?.entry(parseInt(assocData));
                            if (rowData) {
                                self._storedCallbackData = rowData;
                                self._storedCallbackCell = clickedCell;
                                cellCallback(row.rowIndex, column, self._storedCallbackData, clickedCell);
                                return;
                            }
                        }
                        cellCallback(row.rowIndex, column, null, clickedCell);
                    }
                });
            }
        }

        public clearCallbackStorage() {
            this._storedCallbackData = null;
            this._storedCallbackCell = null;
            this._storedCallbackRow = null;
        }

        public getCallbackData() {
            return this._storedCallbackData;
        }

        public getCallbackCell() {
            return this._storedCallbackCell;
        }

        public getCallbackRow() {
            return this._storedCallbackRow;
        }



        public writeData(rowIndex: number, colIndex: number, data: string = ""): void {
            if (this._Table) {
                if (rowIndex >= this._NumRows) {
                    this.insertRow(this._NumRows);   // add the row at the end
                    this.writeData(this._NumRows, colIndex, data);
                }
                else {
                    if (colIndex >= this._NumCols) {
                        this.insertColumn(this._NumCols); // add the column at the end
                        this.writeData(rowIndex, this._NumCols, data);
                    }
                    else {
                        this._Table.rows[rowIndex].cells[colIndex].textContent = data;
                    }
                }
            }
        }

        public deleteData(rowIndex: number, colIndex: number): void {
            if (rowIndex < this._NumRows && colIndex < this._NumCols) {
                this._Table.rows[rowIndex].cells[colIndex].textContent = "";
            }
        }

        public getData(rowIndex: number, colIndex: number): string {
            if (rowIndex < this._NumRows && colIndex < this._NumCols) {
                if (this._Table.rows[rowIndex].cells[colIndex].textContent) {
                    return this._Table.rows[rowIndex].cells[colIndex].textContent as string;
                }
                else
                    return "";
                //return this._Table.rows[rowIndex].cells[colIndex].textContent;
            }
            return "";
        }

        public insertRow(rowIndex: number, ...rowData: string[]): void {
            if (rowIndex > this._NumRows + 1) {
                rowIndex = this._NumRows;
            }

            const newRow = this._Table.insertRow(rowIndex);
            for (let colIndex = 0; colIndex < this._NumCols; colIndex++) {
                let tableCell = newRow.insertCell(colIndex);
                if (colIndex < rowData.length) {
                    tableCell.textContent = rowData[colIndex];
                }
                else {
                    tableCell.textContent = "";
                }
            }
            this._NumRows++;
        }

        public deleteRow(rowIndex: number): void {
            if (rowIndex < this._NumRows) {
                this._Table.deleteRow(rowIndex);
            }
            this._NumRows--;
        }

        public insertColumn(colIndex: number, data: Array<string> = []): void {
            if (colIndex > this._NumCols) {
                colIndex = this._NumCols;
            }
            for (let rowIndex = 0; rowIndex < this._NumRows; rowIndex++) {
                if (rowIndex < data.length) {
                    this._Table.rows[rowIndex].insertCell(colIndex).textContent = data[rowIndex];
                }
            }
            this._NumCols++;
        }

        public deleteColumn(colIndex: number) {
            if (colIndex < this._NumCols) {
                for (let rowIndex = 0; rowIndex < this._NumRows; rowIndex++) {
                    this._Table.rows[rowIndex].deleteCell(colIndex);
                }
            }
            this._NumCols--;
        }
    }

    export class SelectHandler {
        private readonly _SelectElementName: string;
        private readonly _SelectElement: HTMLSelectElement;
        private readonly _OptionHead: string;
        private readonly _OptionID: string;
        public _DataHandler: Data.DataQuerryReader | null; // make it private again
        private _ConstructCallback: () => void;

        constructor(selectElementName: string, handledData: Data.DBGetOperations, queryData: string, optionId: string, optionHead: string, constructCallback: () => void) {

            this._SelectElementName = selectElementName;
            this._SelectElement = document.getElementById(selectElementName) as HTMLSelectElement;
            this._OptionID = optionId;
            this._OptionHead = optionHead;
            this._DataHandler = null;
            this._ConstructCallback = constructCallback;
 
            if (handledData != Data.DBGetOperations.None) {
                let self = this;
                this._DataHandler = new Data.DataQuerryReader(handledData, queryData, function () {
                    self.buildSelect();
                });
            }
            else {
                this.buildSelect();
            }
        }

        private buildSelect() {
            if (this._SelectElement && this._DataHandler) {
                for (let optionNo = 0; optionNo < this._DataHandler.length; optionNo++) {

                    const newOption = document.createElement("option");
                    newOption.value = this._DataHandler.entry(optionNo).value(this._OptionID);
                    newOption.text = this._DataHandler.entry(optionNo).value(this._OptionHead);

                    this._SelectElement.appendChild(newOption);
                }

                if (this._SelectElement.multiple) {
                    this._SelectElement.size = this._DataHandler.length;
                }

                this._ConstructCallback();
            }
        }

        public getData(): Data.DataQuerryReader | null {
            return this._DataHandler;
        }
        
        public setDefaultOption(key: string, value: string) {
            if (this._SelectElement) {
                const newOption = document.createElement("option");
                newOption.value = key;
                newOption.text = value;
                this._SelectElement.prepend(newOption);

                this._SelectElement.value = key;
            }
        }

        public getAssociatedData(selectedOptionId: string): Data.DataIterator | null {
            if (this._DataHandler) {
                for (let optionNo = 0; optionNo < this._DataHandler.length; optionNo++) {
                    if (this._DataHandler.entry(optionNo).value(this._OptionID) == selectedOptionId) {
                        return this._DataHandler.entry(optionNo);
                    }
                }
            }
            return null;
        }

        public setOnSelectCallback(onSelectCallback: (selectedId: string, data?: Data.DataIterator | null) => void) {
            if (this._SelectElement) {

                let self = this;
                this._SelectElement.addEventListener("change", function (event) {
                    const selectedOptionId = (event.target as HTMLOptionElement).value;

                    // In case we need access to the HTML
                    /*let rowDataMap = new Map<string, string>();
                     for (let colNo = 0; colNo < self._NumCols; colNo++) {
                         let key = colNo < self._Header.length ? self._Header[colNo] : colNo.toString();
                         rowDataMap.set(key, row.cells[colNo].innerHTML);
                     }*/

                    onSelectCallback(selectedOptionId, self.getAssociatedData(selectedOptionId));
                });
            }
        }
    }
}