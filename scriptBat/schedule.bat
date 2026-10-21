@echo off
for %%I in ("%~dp0..") do set "ROOT=%%~fI"
php "%ROOT%\artisan" schedule:work