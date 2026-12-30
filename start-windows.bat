@echo off
rem ==========================================================================
rem  Schachverein - fetch the latest version from GitHub and start it locally
rem  with Podman on Windows.
rem
rem  Needs: Git for Windows  (https://git-scm.com/download/win)
rem         Podman           (https://podman.io/docs/installation)
rem         No compose tool is needed: the script uses plain podman commands.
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

rem --- 4. Build and start the containers -----------------------------------
rem This uses plain podman commands instead of "podman compose": on Windows
rem compose hands over to docker-compose, which needs a named pipe that the
rem Podman machine does not always create. The containers match compose.yaml,
rem and the volumes have the same names, so the data is shared with compose.
set "SRCDIR=%SRC:~0,-1%"
set "DB_ENV=-e DB_CONNECTION=mariadb -e DB_HOST=db -e DB_PORT=3306 -e DB_DATABASE=schachverein -e DB_USERNAME=schachverein -e DB_PASSWORD=secret"

podman network exists schachverein || podman network create schachverein >nul || goto :fail

echo Starting the database ...
podman rm -f schachverein-db >nul 2>&1
podman run -d --name schachverein-db --network schachverein --network-alias db ^
    -p 3306:3306 ^
    -e MARIADB_DATABASE=schachverein -e MARIADB_USER=schachverein ^
    -e MARIADB_PASSWORD=secret -e MARIADB_ROOT_PASSWORD=root ^
    -v schachverein_db-data:/var/lib/mysql ^
    docker.io/library/mariadb:10.11 >nul || goto :fail

echo Building the app image ...
podman build -t schachverein-app -f Containerfile . || goto :fail

echo Building the interface ...
podman run --rm -w /app -v "%SRCDIR%:/app" -v schachverein_node_modules:/app/node_modules ^
    docker.io/library/node:24-slim sh -c "npm ci && npm run build" || goto :fail

echo Waiting for the database ...
set /a TRIES=0
:waitdb
podman exec schachverein-db healthcheck.sh --connect --innodb_initialized >nul 2>&1 && goto :dbready
set /a TRIES+=1
if %TRIES% geq 60 (
    echo The database did not start within 3 minutes. Its log:
    podman logs --tail 40 schachverein-db
    goto :fail
)
timeout /t 3 /nobreak >nul
goto :waitdb
:dbready

echo Starting the app ...
podman rm -f schachverein-app >nul 2>&1
podman run -d --name schachverein-app --network schachverein -p 8000:8000 ^
    -v "%SRCDIR%:/var/www/html" -v schachverein_vendor:/var/www/html/vendor ^
    %DB_ENV% schachverein-app sh -c "[ -f .env ] || cp .env.example .env; [ -f vendor/autoload.php ] || composer install --no-interaction; grep -q '^APP_KEY=base64' .env || php artisan key:generate --force; exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload" >nul || goto :fail

rem --- 5. Wait for the app -------------------------------------------------
echo Waiting for the app at %APP_URL% (the first start installs PHP packages) ...
set /a TRIES=0
:wait
curl -s -o nul "%APP_URL%" && goto :ready
set /a TRIES+=1
if %TRIES% geq 100 (
    echo The app did not start within 5 minutes. Its log:
    podman logs --tail 40 schachverein-app
    goto :fail
)
timeout /t 3 /nobreak >nul
goto :wait
:ready

rem --- 6. Database ---------------------------------------------------------
echo Updating the database ...
podman exec schachverein-app php artisan migrate --force || goto :fail

set "SEED=0"
if "%FRESH%"=="1" set "SEED=1"
rem Also when there are no accounts yet, so there is always someone to sign in as.
set "USERS="
for /f "delims=" %%u in ('podman exec schachverein-app php artisan tinker --execute "echo \App\Models\User::count();" 2^>nul') do set "USERS=%%u"
if "%USERS%"=="0" set "SEED=1"
if /i "%OPTION%"=="demo" set "SEED=1"
if "%SEED%"=="1" (
    echo Loading the demo data ...
    podman exec schachverein-app php artisan db:seed --class=DemoSeeder --force || goto :fail
)

rem --- 7. Done -------------------------------------------------------------
echo.
echo The app is running at %APP_URL%
echo Demo sign-in ^(if the demo data is loaded^): admin@example.com / Demo-Passwort-2027!
echo Stop it with:  podman stop schachverein-app schachverein-db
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

:fail
echo.
echo Something went wrong, see the messages above.
pause
exit /b 1
