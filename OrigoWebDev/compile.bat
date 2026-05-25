@echo off
echo COMPILING...

:: echo.
:: call tsc --outfile D:/Origo/Xampp/htdocs/js/<outFile>.js <inFile1>.ts <inFile2>.ts ...

echo.
call tsc --target es2017 --outfile D:/Repos/Origo/Xampp/htdocs/js/DOMHandlers.js DataOperations.ts DOMHandlers.ts CalendarManager.ts

echo.
call tsc --target es2017 --outfile D:/Repos/Origo/Xampp/htdocs/js/Enums.js Enums.ts

echo.
pause