@echo off
chcp 936 >nul
title 备份看板数据库 pd_board
setlocal
set MYSQL_PWD=Gift@2026
set DUMP=E:\MySQL\mysql-26.10.0.1-winx64\bin\mysqldump.exe

for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set TS=%%i
set OUT=E:\MySQL\backup\pd_board_%TS%.sql

if not exist "E:\MySQL\backup" mkdir "E:\MySQL\backup"

"%DUMP%" --single-transaction --quick --default-character-set=utf8mb4 --set-gtid-purged=OFF -u root pd_board > "%OUT%"

if exist "%OUT%" (
  echo 已导出：%OUT%
  for %%A in ("%OUT%") do echo 文件大小：%%~zA 字节
) else (
  echo 导出失败，请先双击 E:\MySQL\启动MySQL.vbs 启动数据库。
)
ping -n 4 127.0.0.1 >nul