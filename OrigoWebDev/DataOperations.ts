/// <reference path="Operations.ts" />

namespace Data {

    declare var EnableLogging: boolean;
    export function Log(logText: string, formData: FormData | null = null) {
        if (typeof (EnableLogging) !== 'undefined') {
            if (formData) {
                console.log(logText);
                console.log(...formData);
            }
            else {
                console.log(logText);
            }
            
        }
    }

    export class DataIterator {
        private _CurEntry: Element | null;

        constructor(entry: Element | null) {
            this._CurEntry = entry;
        }

        public next() {
            this._CurEntry = this._CurEntry?.nextElementSibling as Element;
        }

        public end(): boolean {
            return this._CurEntry != null;
        }

        public value(tagOrNo: string | number): string {
            let element = null;

            if (this._CurEntry) {
                if (typeof (tagOrNo) == "string") {
                    element = this._CurEntry.getElementsByTagName(tagOrNo)[0];
                }
                else {
                    element = this._CurEntry.childNodes[tagOrNo];
                }
            }

            if (element && element.childNodes.length > 0 && element.childNodes[0].nodeValue) {
                return element.childNodes[0].nodeValue;
            }
            else {
                return "";
            }
        }
    }

    export class DataQuerryReader {
        private _DBOperation: DBGetOperations;
        public _XML: HTMLDocument | null;
        private _QueryData: string;
        private _NoElements: number;
        private _NoDataElements: number;

        constructor(dbOperation: DBGetOperations, queryData: string, callback: Function) {
            this._DBOperation = dbOperation;
            this._XML = null;
            this._QueryData = queryData;
            this._NoElements = 0;
            this._NoDataElements = 0;

            this.requestData(callback);
        }

        private requestData(callback: Function) {
            let self = this;

            const xmlhttp = new XMLHttpRequest();
            xmlhttp.onreadystatechange = function () {
                if (this.readyState == XMLHttpRequest.DONE) {
                    if (this.status == 200) {
                        let parser = new DOMParser();
                        self._XML = parser.parseFromString(this.responseText, "text/xml");

                        const dataEntry = self._XML.getElementsByTagName("entry_data");
                        if (dataEntry) {
                            self._NoElements = dataEntry.length;

                            if (dataEntry.length > 0) {
                                self._NoDataElements = dataEntry[0].childNodes.length;
                            }
                        }

                        Log("Response: " + this.responseText);
                    }
                    callback();
                }
            }

            let request = "/php/db_access.php?oper=" + this._DBOperation;
            if (this._QueryData.length > 0) {
                request = request + "&" + this._QueryData;
            }
            Log("Requested operation " + this._DBOperation + " with data: " + this._QueryData);
            
            xmlhttp.open("GET", request, true);
            xmlhttp.send();
        }

        public refreshData(callback: Function) {
            this._XML = null;
            this._NoElements = 0;
            this._NoDataElements = 0;

            this.requestData(callback);
        }

        public get width(): number {
            return this._NoDataElements;
        }

        public get length(): number {
            return this._NoElements;
        }

        public begin(): any {
            if (this._XML) {
                return this._XML?.getElementsByTagName("entry_data")[0];
            }
            return null;
        }

        public entry(entryNo: number): DataIterator {
            return new DataIterator(this._XML?.getElementsByTagName("entry_data")[entryNo] as Element);
        }
    }

    export function addFormListener(dbOperation: DBSetOperations, buttonName: string, formName: string, formDataCallback: Function, emptyFormData: boolean = false) {
        let form = document.getElementById(formName) as HTMLFormElement;
        let button = document.getElementById(buttonName) as HTMLButtonElement;
        if (form && button) {
            button.addEventListener("click", function (event) {
                if (typeof (EnableLogging) !== 'undefined') {
                    event.preventDefault();
                }
                formDataCallback(new DataQuerryWriter(dbOperation, form, emptyFormData, event));
            });
        }
    }

    export class DataQuerryWriter {
        private _DBOperation: DBSetOperations;
        private _Form: HTMLFormElement;
        private _FormData: FormData;
        private _ReadyToSend: boolean;
        private _Event: Event;

        constructor(dbOperation: DBSetOperations, form: HTMLFormElement, emptyFormData: boolean, event: Event) {
            this._DBOperation = dbOperation;
            this._Form = form;
            this._ReadyToSend = true;
            if (emptyFormData) {
                this._FormData = new FormData();
            }
            else {
                this._FormData = new FormData(form);
            }
            this._Event = event;
        }

        public addFormData(key: string, value: string) {
            this._FormData.append(key, value);
        }

        public removeFormData(key: string) {
            this._FormData.delete(key);
        }

        public pushData(onSuccessCallback: Function) {
            if (this._Form && this._ReadyToSend) {

                const xmlhttp = new XMLHttpRequest();
                let self = this;
                xmlhttp.onreadystatechange = function () {
                    if (this.readyState == XMLHttpRequest.DONE) {
                        if (this.status == 200) {
                            Log(this.responseText);
                            onSuccessCallback();
                        }
                        else {
                            if (this.status == 403) {
                                alert(this.responseText);
                                self._Event.preventDefault();
                                return false;
                            }
                            else {
                                console.log("Request failed with status(" + xmlhttp.status + ") and response: " + this.responseText);
                            }
                        }
                    }
                }

                let request = "/php/db_update.php?oper=" + this._DBOperation;
                Log("Requested operation " + this._DBOperation + " with data: ", this._FormData);

                xmlhttp.open("POST", request, true);
                xmlhttp.send(this._FormData);
            }
            else {
                this._Event.preventDefault();
            }
        }

        // Validation methods
        public validateStringMinLength(key: string, minLength: number, entryName: string) {
            if (this._ReadyToSend) {
                const formEntry = this._FormData.get(key) as string;
                if (formEntry) {
                    if (formEntry.length < minLength) {
                        alert(entryName + " length must be of minimum " + minLength + "!");
                        this._ReadyToSend = false;
                    }
                }
                else {
                    alert("You must complete " + entryName + "!");
                    this._ReadyToSend = false;
                }
            }
        }

        public validateStringMaxLength(key: string, maxLength: number, entryName: string) {
            if (this._ReadyToSend) {
                const formEntry = this._FormData.get(key) as string;
                if (formEntry) {
                    if (formEntry.length > maxLength) {
                        alert(entryName + " length must be of maximum " + maxLength + "!");
                        this._ReadyToSend = false;
                    }
                }
                else {
                    alert("You must complete " + entryName + "!");
                    this._ReadyToSend = false;
                }
            }
        }

        public validateStringLength(key: string, length: number, entryName: string) {
            if (this._ReadyToSend) {
                const formEntry = this._FormData.get(key) as string;
                if (formEntry) {
                    if (formEntry.length != length) {
                        alert(entryName + " length must be equal to " + length + "!");
                        this._ReadyToSend = false;
                    }
                }
                else {
                    alert("You must complete " + entryName + "!");
                    this._ReadyToSend = false;
                }
            }
        }

        public validateStringContainsOnly(key: string, regex: RegExp, entryName: string, type: string) {
            if (this._ReadyToSend) {
                const formEntry = this._FormData.get(key) as string;
                if (formEntry) {
                    if (!regex.test(formEntry)) {
                        alert(entryName + " must contain only " + type + "!");
                        this._ReadyToSend = false;
                    }
                }
                else {
                    alert("You must complete " + entryName + "!");
                    this._ReadyToSend = false;
                }
            }
        }

        public validateNumberMinValue(key: string, minValue: number, entryName: string) {
            if (this._ReadyToSend) {
                const formEntry = this._FormData.get(key) as string;
                const entryAsNumber = parseInt(formEntry);
                if (!isNaN(entryAsNumber)) {
                    if (entryAsNumber < minValue) {
                        alert(entryName + " value must be minimum " + minValue + "!");
                        this._ReadyToSend = false;
                    }
                }
                else {
                    alert("You must complete " + entryName + "!");
                    this._ReadyToSend = false;
                }
            }
        }

        public validateNumberMaxValue(key: string, maxValue: number, entryName: string) {
            if (this._ReadyToSend) {
                const formEntry = this._FormData.get(key) as string;
                const entryAsNumber = parseInt(formEntry);
                if (!isNaN(entryAsNumber)) {
                    if (entryAsNumber > maxValue) {
                        alert(entryName + " value must be maximum " + maxValue + "!");
                        this._ReadyToSend = false;
                    }
                }
                else {
                    alert("You must complete " + entryName + "!");
                    this._ReadyToSend = false;
                }
            }
        }
    }

    export enum DBCheckRule {
        OtherUsersInHoliday,
        UsersInHoliday,
        None
    }

    export class RuleValidator {
        private readonly _DivElement: HTMLDivElement;
        private readonly _Rules: string;

        constructor(divElementName: string, ...checkRules: Data.DBCheckRule[]) {
            this._DivElement = document.getElementById(divElementName) as HTMLDivElement;

            this._Rules = "";
            for (let ruleIndex = 0; ruleIndex < checkRules.length; ruleIndex++) {
                this._Rules += `${checkRules[ruleIndex]}`;
            }
        }

        public validate(queryData: Object) {
            const xmlhttp = new XMLHttpRequest();
            let self = this;
            xmlhttp.onreadystatechange = function () {
                if (this.readyState == XMLHttpRequest.DONE && this.status == 200) {
                    Log(this.responseText);
                    self._DivElement.textContent = "";
                    self._DivElement.appendChild(document.createElement("br"));
                    self._DivElement.appendChild(document.createTextNode(this.responseText));
                    self._DivElement.appendChild(document.createElement("br"));
                }
                else {
                    self._DivElement.appendChild(document.createElement("br"));
                    self._DivElement.appendChild(document.createTextNode("ERROR: Unable to validate conditions"));
                    self._DivElement.appendChild(document.createElement("br"));
                }
            }

            let request = "/php/db_rules.php?rules=" + this._Rules;
            Log("Requested rules: " + this._Rules + " with data " + JSON.stringify(queryData));

            xmlhttp.open("POST", request, true);
            xmlhttp.send(JSON.stringify(queryData));
        }
    }
}