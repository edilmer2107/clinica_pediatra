# ============================================================================
#  Pruebas en la PC local (Windows PowerShell) — SonarQube + OWASP ZAP
#  Uso:  1) Abrir PowerShell en la carpeta U3-Trabajo
#        2) $env:SONAR_TOKEN = "<pegue aquí su token de SonarQube>"   (no lo comparta)
#        3) powershell -ExecutionPolicy Bypass -File .\clinica_pediatra\docs\pruebas\ejecutar_pruebas_windows.ps1
# ============================================================================
$ErrorActionPreference = "Stop"
$base = Get-Location
if (-not (Test-Path "$base\clinica_pediatra")) {
    git clone https://github.com/edilmer2107/clinica_pediatra.git
}
Set-Location "$base\clinica_pediatra"
git pull

# ---------- 1. SonarQube (requiere Node.js; usa el scanner oficial vía npx) ----------
if (-not $env:SONAR_TOKEN) { Write-Error "Defina primero `$env:SONAR_TOKEN con un token de SonarQube (My Account > Security)." }
npx --yes sonarqube-scanner@4 `
    "-Dsonar.host.url=http://localhost:9000" `
    "-Dsonar.token=$env:SONAR_TOKEN"
Write-Host "`nListo. Abra http://localhost:9000/dashboard?id=clinica_pediatra" -ForegroundColor Green

# ---------- 2. OWASP ZAP baseline del despliegue (requiere ZAP instalado) ----------
$zap = "C:\Program Files\ZAP\Zed Attack Proxy\zap.bat"
if (Test-Path $zap) {
    $plan = Get-Content "docs\pruebas\zap\plan_baseline_render.yaml" -Raw
    $plan = $plan -replace '/home/user/clinica_pediatra/docs/pruebas/zap', ((Get-Location).Path + '\docs\pruebas\zap').Replace('\','/')
    Set-Content -Path "$env:TEMP\plan_zap.yaml" -Value $plan
    & $zap -cmd -autorun "$env:TEMP\plan_zap.yaml"
    Write-Host "Reporte ZAP en docs\pruebas\zap\zap_baseline_render.html" -ForegroundColor Green
} else { Write-Host "No se encontró ZAP en $zap; ejecute el escaneo desde la interfaz (Automated Scan)." }
