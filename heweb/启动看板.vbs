' 启动看板：后台拉起 PHP 服务（无窗口），再用 Edge 应用模式全屏打开看板
Set sh = CreateObject("WScript.Shell")

' 1) 端口 8090 没被占用才启动服务，避免重复开进程
rc = sh.Run("powershell -NoProfile -WindowStyle Hidden -Command ""if(Get-NetTCPConnection -LocalPort 8090 -State Listen -ErrorAction SilentlyContinue){exit 0}else{exit 1}""", 0, True)
If rc <> 0 Then
    ' 改成 0.0.0.0:8090，支持局域网访问
    sh.Run """E:\MySQL\php\php.exe"" -S 0.0.0.0:8090 -t ""E:\PD""", 0, False
    WScript.Sleep 1500
End If

' 2) 全屏打开看板（本机依旧用 127.0.0.1）
edge = "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
If Not CreateObject("Scripting.FileSystemObject").FileExists(edge) Then
    edge = "C:\Program Files\Microsoft\Edge\Application\msedge.exe"
End If
sh.Run """" & edge & """ --app=http://127.0.0.1:8090/index.php --start-fullscreen", 1, False
