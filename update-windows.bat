@echo off
rem ==========================================================================
rem  Schachverein - fetch the latest version of all files from GitHub.
rem  Starts nothing; use start-windows.bat for that.
rem
rem  Needs: Git for Windows  (https://git-scm.com/download/win)
rem
rem  The script can live inside a copy of the repository, or on its own in any
rem  folder: then it clones the repository into a "schachverein" subfolder.
rem  Files you changed yourself are only overwritten after you confirm.
rem ==========================================================================

rem The update may replace this very file while it runs, which confuses cmd.
rem So run from a copy in the temp folder and pass on where we came from.
if /i not "%~1"=="--from-temp" (
    copy /y "%~f0" "%TEMP%\schachverein-update.bat" >nul
    call "%TEMP%\schachverein-update.bat" --from-temp "%~dp0"
    exit /b %errorlevel%
)

setlocal EnableExtensions
set "HERE=%~2"
set "REPO_URL=https://github.com/norabor/schachverein.git"
set "BRANCH=main"

echo.
echo === Schachverein: get the latest version ===
echo.

where git >nul 2>&1 || (
    echo Git was not found. Install Git for Windows: https://git-scm.com/download/win
    goto :fail
)

if exist "%HERE%.git" (
    set "SRC=%HERE%"
) else (
    set "SRC=%HERE%schachverein\"
)
if not exist "%SRC%.git" (
    echo Cloning %REPO_URL% into %SRC%
    git clone --branch %BRANCH% "%REPO_URL%" "%SRC%" || goto :fail
    goto :done
)
cd /d "%SRC%" || goto :fail

echo Fetching from GitHub ...
git fetch origin %BRANCH% || goto :fail

rem Local changes: changed or deleted tracked files, or commits not on GitHub.
set "DIRTY=0"
git diff --quiet HEAD || set "DIRTY=1"
for /f %%c in ('git rev-list --count origin/%BRANCH%..HEAD') do if not "%%c"=="0" set "DIRTY=1"
for /f "delims=" %%b in ('git rev-parse --abbrev-ref HEAD') do set "CURRENT=%%b"
if not "%CURRENT%"=="%BRANCH%" set "DIRTY=1"

if "%DIRTY%"=="1" (
    echo.
    echo This copy has changes that are not on GitHub ^(or is on branch "%CURRENT%"^):
    git status --short --branch
    echo.
    choice /c YN /m "Throw these changes away and take the GitHub version"
    if errorlevel 2 (
        echo Nothing was changed.
        goto :end
    )
)

git checkout -q -B %BRANCH% origin/%BRANCH% --force || goto :fail
git reset -q --hard origin/%BRANCH% || goto :fail

:done
cd /d "%SRC%"
for /f "delims=" %%v in ('git log -1 "--format=%%h %%cs %%s"') do echo Now at: %%v
echo.
echo Up to date. Files you added yourself were left alone.
:end
pause
exit /b 0

:fail
echo.
echo Something went wrong, see the messages above.
pause
exit /b 1
