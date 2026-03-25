@echo off
title LAVA_MARKET — BOOT SEQUENCE
color 0A
echo.
echo  ██╗      █████╗ ██╗   ██╗ █████╗     ███╗   ███╗ █████╗ ██████╗ ██╗  ██╗███████╗████████╗
echo  ██║     ██╔══██╗██║   ██║██╔══██╗    ████╗ ████║██╔══██╗██╔══██╗██║ ██╔╝██╔════╝╚══██╔══╝
echo  ██║     ███████║██║   ██║███████║    ██╔████╔██║███████║██████╔╝█████╔╝ █████╗     ██║
echo  ██║     ██╔══██║╚██╗ ██╔╝██╔══██║    ██║╚██╔╝██║██╔══██║██╔══██╗██╔═██╗ ██╔══╝     ██║
echo  ███████╗██║  ██║ ╚████╔╝ ██║  ██║    ██║ ╚═╝ ██║██║  ██║██║  ██║██║  ██╗███████╗   ██║
echo  ╚══════╝╚═╝  ╚═╝  ╚═══╝  ╚═╝  ╚═╝    ╚═╝     ╚═╝╚═╝  ╚═╝╚═╝  ╚═╝╚═╝  ╚═╝╚══════╝   ╚═╝
echo.
echo  INICIANDO SISTEMA...
echo.

cd /d "%~dp0"

echo  [1/3] Abriendo Terminal 1 — PHP SERVER (localhost:8000)
start "LAVA — PHP SERVER" cmd /k "color 0A && echo [TERMINAL 1] PHP SERVER && php artisan serve"

echo  [2/3] Abriendo Terminal 2 — QUEUE WORKER (emails + jobs)
start "LAVA — QUEUE WORKER" cmd /k "color 0B && echo [TERMINAL 2] QUEUE WORKER && php artisan queue:work --tries=3"

echo  [3/3] Abriendo Terminal 3 — STRIPE WEBHOOK LISTENER
start "LAVA — STRIPE LISTENER" cmd /k "color 0E && echo [TERMINAL 3] STRIPE LISTENER && echo. && echo IMPORTANTE: Copia el whsec_... que aparece abajo y actualiza .env ^> STRIPE_WEBHOOK_SECRET && echo. && stripe listen --forward-to localhost:8000/stripe/webhook"

echo.
echo  ════════════════════════════════════════════════════════
echo   Sistema iniciado. 3 terminales abiertas.
echo.
echo   RECUERDA: Cuando stripe listener arranque,
echo   copia el whsec_... nuevo y ponlo en .env si cambio.
echo.
echo   URL del mercado: http://localhost:8000/market
echo   Panel admin:     http://localhost:8000/lava-admin/dashboard
echo  ════════════════════════════════════════════════════════
echo.
pause
