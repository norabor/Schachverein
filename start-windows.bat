@echo off
rem ==========================================================================
rem  Schachverein - fetch the latest version from GitHub and start it locally
rem  with Podman on Windows.
rem
rem  Needs: Git for Windows  (https://git-scm.com/download/win)
rem         Podman           (https://podman.io/docs/installation)
rem         with "podman compose" working (Podman Desktop sets this up).
rem
rem  Use:   start-windows.bat          update and start
rem         start-windows.bat demo     also load the demo accounts and members
rem
rem  The script can live inside a copy of the repository, or on its own in any
rem  folder: then it clones the repository into a "schachverein" subfolder.
rem ==========================================================================

rem "git pull" may replace this very file while it runs, which confuses cmd.
rem So run from a copy in the temp folder and pass on where we came from.
if /i not "%~1"=="--from-temp" (
    copy /y "%~f0" "%TEMP%\schachverein-start.bat" >nul
    call "%TEMP%\schachverein-start.bat" --from-temp "%~dp0" %*
    exit /b %errorlevel%
)

setlocal EnableExtensions
set "HERE=%~2"
set "OPTION=%~3"
set "REPO_URL=https://github.com/norabor/schachverein.git"
set "BRANCH=main"
set "APP_URL=http://localhost:8000"
set "FRESH=0"

echo.
echo === Schachverein: update and start ===
echo.

rem --- 1. Tools ------------------------------------------------------------
where git >nul 2>&1 || (
    echo Git was not found. Install Git for Windows: https://git-scm.com/download/win
    goto :fail
)
where podman >nul 2>&1 || (
    echo Podman was not found. Install Podman: https://podman.io/docs/installation
    goto :fail
)

rem --- 2. Find or clone the source -----------------------------------------
if exist "%HERE%.git" (
    set "SRC=%HERE%"
) else (
    set "SRC=%HERE%schachverein\"
)
if not exist "%SRC%.git" (
    echo Cloning %REPO_URL% into %SRC%
    git clone --branch %BRANCH% "%REPO_URL%" "%SRC%" || goto :fail
    set "FRESH=1"
)
cd /d "%SRC%" || goto :fail

if "%FRESH%"=="0" (
    echo Fetching the latest source from GitHub ...
    git fetch origin %BRANCH% || goto :fail
    for /f "delims=" %%b in ('git rev-parse --abbrev-ref HEAD') do set "CURRENT=%%b"
    call :pull || goto :fail
)
for /f "delims=" %%v in ('git log -1 "--format=%%h %%cs %%s"') do echo Version: %%v
echo.

rem --- 3. Podman machine ---------------------------------------------------
podman info >nul 2>&1
if errorlevel 1 (
    podman machine list --format "{{.Name}}" 2>nul | findstr /r "." >nul
    if errorlevel 1 (
        echo Creating the Podman machine, this takes a few minutes the first time ...
        podman machine init || goto :fail
    )
    echo Starting the Podman machine ...
    podman machine start
    podman info >nul 2>&1 || (
        echo Podman is not reachable. Start the Podman machine in Podman Desktop and try again.
        goto :fail
    )
)

rem "podman compose" hands over to docker-compose, which talks to Podman through
rem a Windows named pipe. That pipe is sometimes missing although the machine
rem runs (for example after sleep or when the machine was started elsewhere).
rem A restart of the machine creates it again.
set "PIPE="
for /f "delims=" %%p in ('podman machine inspect --format "{{.ConnectionInfo.PodmanPipe.Path}}" 2^>nul') do set "PIPE=%%p"
if not "%PIPE:~0,2%"=="\\" set "PIPE="
set "RESTART=0"
if defined PIPE call :pipe_ok || set "RESTART=1"
if "%RESTART%"=="1" (
    echo The connection pipe of the Podman machine is missing. Restarting the machine ...
    podman machine stop
    podman machine start || goto :fail
    call :pipe_ok || (
        echo The pipe %PIPE% is still missing. Restart Podman Desktop or Windows and try again.
        goto :fail
    )
)

rem --- 4. Build and start the containers -----------------------------------
echo Building and starting the containers ...
podman compose up -d --build app || (
    echo.
    echo If the message above says it cannot connect to the docker API, run
    echo   podman machine stop ^&^& podman machine start
    echo and start this script again.
    goto :fail
)

echo Building the interface ...
podman compose run --rm assets || goto :fail

rem --- 5. Wait for the app -------------------------------------------------
echo Waiting for the app at %APP_URL% (the first start installs PHP packages) ...
set /a TRIES=0
:wait
curl -s -o nul "%APP_URL%" && goto :ready
set /a TRIES+=1
if %TRIES% geq 100 (
    echo The app did not start within 5 minutes. Its log:
    podman compose logs --tail 40 app
    goto :fail
)
timeout /t 3 /nobreak >nul
goto :wait
:ready

rem --- 6. Database ---------------------------------------------------------
echo Updating the database ...
podman compose exec -T app php artisan migrate --force || goto :fail

set "SEED=0"
if "%FRESH%"=="1" set "SEED=1"
if /i "%OPTION%"=="demo" set "SEED=1"
if "%SEED%"=="1" (
    echo Loading the demo data ...
    podman compose exec -T app php artisan db:seed --class=DemoSeeder --force || goto :fail
)

rem --- 7. Done -------------------------------------------------------------
echo.
echo The app is running at %APP_URL%
echo Demo sign-in ^(if the demo data is loaded^): admin@example.com / Demo-Passwort-2027!
echo Stop it with:  cd /d "%SRC%" ^&^& podman compose down
echo.
start "" "%APP_URL%"
pause
exit /b 0

rem --- Bring the checked-out branch up to date -----------------------------
:pull
if not "%CURRENT%"=="%BRANCH%" (
    echo The folder is on branch "%CURRENT%", not "%BRANCH%". Switching to %BRANCH% ...
    git checkout %BRANCH% || (
        echo Could not switch to %BRANCH%. Commit or stash your changes first.
        exit /b 1
    )
)
git merge --ff-only origin/%BRANCH% || (
    echo Your local copy has changes that are not on GitHub, so it was not updated.
    echo Commit or stash them, or run "git status" in %SRC% to see them.
    exit /b 1
)
exit /b 0

:pipe_ok
powershell -NoProfile -Command "if (Test-Path -LiteralPath '%PIPE%') { exit 0 } else { exit 1 }"
exit /b %errorlevel%

:fail
echo.
echo Something went wrong, see the messages above.
pause
exit /b 1
