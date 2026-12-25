@echo off
setlocal EnableExtensions EnableDelayedExpansion
cd /d "%~dp0"

rem ============================================================
rem  Web Control Panel - Push to GitHub + Deploy to VPS
rem
rem  GitHub : https://github.com/webspaceit/my-cpanel (branch: main)
rem  Live   : http://cpanel.bkabd.com/
rem  Server : root@cpanel.bkabd.com:/var/www/cpanel
rem
rem  How deployment works:
rem    This script commits your changes and pushes them to GitHub.
rem    It then packs the committed files with "git archive" (so .env,
rem    data/ and other gitignored files are never sent) and copies
rem    the pack to the server over SSH. On the server it extracts the
rem    files over /var/www/cpanel, then re-applies the permissions the
rem    installer uses:
rem      - code            : root:www-data
rem      - data/ runtime/  : www-data:www-data (775)
rem      - .env            : 640 root:www-data
rem
rem  Login uses an SSH key, so no password is asked:
rem    private key : %USERPROFILE%\.ssh\id_ed25519_cpanel
rem    public key  : %USERPROFILE%\.ssh\id_ed25519_cpanel.pub
rem
rem  The public key must be in /root/.ssh/authorized_keys on the server.
rem  Add it once from the provider console:
rem    mkdir -p /root/.ssh && chmod 700 /root/.ssh
rem    echo 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIPAFJ1W/bYy8lUd0aPwn2qTKcOqZuYO61y1Q2JQ9hGG2 cpanel-deploy' >> /root/.ssh/authorized_keys
rem    chmod 600 /root/.ssh/authorized_keys
rem ============================================================

rem ---------- edit these if needed ----------
set "APP_NAME=Control Panel"
set "GH_REMOTE=origin"
set "GH_BRANCH=main"
set "LIVE_URL=http://cpanel.bkabd.com/"
set "SRV_USER=root"
set "SRV_HOST=cpanel.bkabd.com"
set "SRV_PATH=/var/www/cpanel"
set "SSH_KEY=%USERPROFILE%\.ssh\id_ed25519_cpanel"

set "SSH_EXE=C:\Windows\System32\OpenSSH\ssh.exe"
set "SCP_EXE=C:\Windows\System32\OpenSSH\scp.exe"
set "GIT_EXE=C:\Program Files\Git\cmd\git.exe"
if not exist "%GIT_EXE%" set "GIT_EXE=git"
set "PATH=C:\Program Files\Git\cmd;C:\Program Files\Git\mingw64\bin;%PATH%"

set "SSH_KEYARG=-i "%SSH_KEY%" -o IdentitiesOnly=yes -o BatchMode=yes"
set "SSH_OPTS=-o StrictHostKeyChecking=accept-new -o ConnectTimeout=20"
set "TARBALL=%TEMP%\cpanel-deploy.tar.gz"

rem ---------- sanity checks ----------
if not exist "index.php" goto wrong_dir
if not exist "app\controller" goto wrong_dir
if not exist "%SSH_EXE%" goto no_ssh
if not exist "%SSH_KEY%" goto no_key

echo ============================================================
echo   %APP_NAME% - Push to GitHub + Deploy to Server
echo   GitHub : %GH_REMOTE%/%GH_BRANCH%
echo   Live   : %LIVE_URL%
echo ============================================================
echo.

rem ---------- 0. check the server login first ----------
echo [1/5] Checking server login ...
set "SSH_LOG=%TEMP%\cpanel-deploy-ssh.log"
"%SSH_EXE%" %SSH_KEYARG% %SSH_OPTS% %SRV_USER%@%SRV_HOST% "echo LOGIN_OK" >"%SSH_LOG%" 2>&1
if errorlevel 1 (
    type "%SSH_LOG%"
    findstr /c:"timed out" "%SSH_LOG%" >nul && goto login_timeout
    goto login_failed
)
type "%SSH_LOG%"
echo       Login OK.

echo.
echo Current changes:
"%GIT_EXE%" status --short
if errorlevel 1 goto failed
echo.

set "COMMIT_MSG="
set /p "COMMIT_MSG=Commit message (press Enter for 'Update panel'): "
if not defined COMMIT_MSG set "COMMIT_MSG=Update panel"

rem ---------- 1. stage + commit ----------
echo.
echo [2/5] Staging and committing changes ...
"%GIT_EXE%" add -A
if errorlevel 1 goto add_failed
"%GIT_EXE%" diff --cached --quiet
if not errorlevel 1 (
    echo       Nothing new to commit.
) else (
    "%GIT_EXE%" commit -m "%COMMIT_MSG%"
    if errorlevel 1 goto commit_failed
)

set "LOCAL_HEAD="
for /f %%H in ('"%GIT_EXE%" rev-parse HEAD') do set "LOCAL_HEAD=%%H"
if not defined LOCAL_HEAD goto failed

rem ---------- 2. push to GitHub ----------
echo.
echo [3/5] Pushing to GitHub (%GH_REMOTE%/%GH_BRANCH%) ...
"%GIT_EXE%" push %GH_REMOTE% %GH_BRANCH%
if errorlevel 1 goto push_failed
echo       GitHub is at !LOCAL_HEAD:~0,7!

rem ---------- 3. pack committed files ----------
echo.
echo [4/5] Packing committed files ...
if exist "%TARBALL%" del "%TARBALL%" >nul 2>&1
"%GIT_EXE%" archive --format=tar.gz -o "%TARBALL%" HEAD
if errorlevel 1 goto pack_failed
echo       Packed to %TARBALL%

echo       Copying pack to server ...
"%SCP_EXE%" %SSH_KEYARG% %SSH_OPTS% "%TARBALL%" %SRV_USER%@%SRV_HOST%:/tmp/cpanel-deploy.tar.gz
if errorlevel 1 goto scp_failed

rem ---------- 4. deploy ----------
echo.
echo [5/5] Deploying files to %SRV_PATH% ...
rem No "!" characters in the remote command: delayed expansion would eat them.
"%SSH_EXE%" %SSH_KEYARG% %SSH_OPTS% %SRV_USER%@%SRV_HOST% "cd %SRV_PATH% && tar xzf /tmp/cpanel-deploy.tar.gz && rm -f /tmp/cpanel-deploy.tar.gz && chown -R root:www-data %SRV_PATH% && chmod -R a+rX %SRV_PATH% && test -f %SRV_PATH%/.env && chmod 640 %SRV_PATH%/.env && chown root:www-data %SRV_PATH%/.env && chown -R www-data:www-data %SRV_PATH%/data %SRV_PATH%/runtime && chmod -R 775 %SRV_PATH%/data %SRV_PATH%/runtime && install -m 755 %SRV_PATH%/bin/cpanel-helper /usr/local/bin/cpanel-helper && sed -i 's/\r$//' /usr/local/bin/cpanel-helper && php -l index.php >/dev/null && php -l app/model/PanelUser.php >/dev/null && php -l app/controller/PanelUserController.php >/dev/null && echo DEPLOY_OK"
if errorlevel 1 goto deploy_failed

if exist "%TARBALL%" del "%TARBALL%" >nul 2>&1

echo.
echo ============================================================
echo   Done.
echo   GitHub : https://github.com/webspaceit/my-cpanel/commit/!LOCAL_HEAD!
echo   Live   : %LIVE_URL%
echo ============================================================
goto end

rem ---------- error handlers ----------
:wrong_dir
echo.
echo ERROR: this is not the control panel project root.
echo   Running from : %CD%
echo   Expected     : index.php, app\controller
echo.
echo This script stages EVERYTHING with "git add -A", so run it only
echo from the project folder itself.
goto failed_hint_free

:no_ssh
echo.
echo ERROR: Windows OpenSSH not found at "%SSH_EXE%".
echo   Install the "OpenSSH Client" optional feature, then re-run.
goto failed_hint_free

:no_key
echo.
echo ERROR: SSH key not found at:
echo   %SSH_KEY%
echo.
echo Create it with:
echo   ssh-keygen -t ed25519 -f "%SSH_KEY%" -N ""
echo Then add the .pub file to /root/.ssh/authorized_keys on the server.
goto failed_hint_free

:login_timeout
echo.
echo ERROR: %SRV_HOST% did not answer on the SSH port.
echo   Nothing was committed, pushed or deployed.
echo   The server is up, but SSH from this PC is blocked or filtered.
echo   The firewall or fail2ban on the server may block this IP.
echo.
echo Fix it in the panel at %LIVE_URL% :
echo   1. Security ^> Fail2ban -^> click unban for your IP if it is listed.
echo   2. Security ^> Firewall -^> delete a deny rule for your IP,
echo      or add an allow rule for your IP.
echo   3. Security ^> SSH -^> check the SSH port.
echo   If SSH still times out, ask the server provider to allow SSH
echo   from your IP (find it at https://api.ipify.org).
echo.
echo Then run this script again.
goto failed_hint_free

:login_failed
echo.
echo ERROR: cannot log in to %SRV_USER%@%SRV_HOST% with the SSH key.
echo   Nothing was committed, pushed or deployed.
echo.
echo Add the public key on the server from the provider console:
echo   mkdir -p /root/.ssh ^&^& chmod 700 /root/.ssh
type "%SSH_KEY%.pub" 2>nul
echo   ^(append the line above to /root/.ssh/authorized_keys^)
echo   chmod 600 /root/.ssh/authorized_keys
echo.
echo Then run this script again.
goto failed_hint_free

:add_failed
echo.
echo ERROR: git add failed. Nothing was committed or deployed.
goto failed

:commit_failed
echo.
echo ERROR: git commit failed. Nothing was pushed or deployed.
echo   Check git user.name / user.email or a failing hook.
goto failed

:push_failed
echo.
echo ERROR: git push to GitHub failed. Nothing was deployed.
echo   If GitHub has newer commits, run:  git pull --rebase origin %GH_BRANCH%
echo   Then run this script again.
goto failed

:pack_failed
echo.
echo ERROR: git archive failed. GitHub may be updated; nothing was deployed.
goto failed

:scp_failed
echo.
echo ERROR: could not copy the pack to the server.
echo   GitHub was already updated; fix SSH and re-run to deploy.
goto failed

:deploy_failed
echo.
echo ERROR: deploy step failed on the server.
echo   GitHub is already updated; nothing was lost.
echo   Check that %SRV_PATH% exists and PHP is installed, then re-run.
goto failed

:failed
echo.
echo Push/deploy stopped because a command failed. Review the message above.

:failed_hint_free
:end
echo.
pause
