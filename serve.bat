@echo off
REM Starts the API using the project-local php.ini (enables fileinfo/sqlite on Windows).
php -c "%~dp0php.local.ini" -S 127.0.0.1:8000 -t "%~dp0public"
