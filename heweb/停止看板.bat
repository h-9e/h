@echo off
chcp 936 >nul
title 停止看板服务
powershell -NoProfile -Command "$c=Get-NetTCPConnection -LocalPort 8090 -State Listen -ErrorAction SilentlyContinue; if($c){ $c | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }; Write-Host '看板服务已停止（浏览器窗口关掉即可）' -ForegroundColor Green } else { Write-Host '看板服务当前没有运行' -ForegroundColor Yellow }"
ping -n 3 127.0.0.1 >nul