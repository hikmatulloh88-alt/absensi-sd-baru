# ============================================================
# install_poppler.ps1
# Jalankan sebagai Administrator untuk install Poppler (pdftotext)
# di C:\poppler\bin\ agar impor PDF RKAS berfungsi.
# ============================================================

$ErrorActionPreference = "Stop"
$installDir = "C:\poppler"
$binDir     = "$installDir\bin"

Write-Host "`n=== Installer Poppler for Windows ===" -ForegroundColor Cyan
Write-Host "Target instalasi: $binDir`n"

# Cek jika sudah ada
if (Test-Path "$binDir\pdftotext.exe") {
    Write-Host "pdftotext sudah terinstall di $binDir" -ForegroundColor Green
    & "$binDir\pdftotext.exe" -v 2>&1 | Select-Object -First 2
    Write-Host "`nTidak perlu menginstall ulang. Selesai." -ForegroundColor Green
    pause
    exit 0
}

# URL releases Poppler (versi stabil)
$releases = @(
    "https://github.com/oschwartz10612/poppler-windows/releases/download/v24.02.0-0/Release-24.02.0-0.zip",
    "https://github.com/oschwartz10612/poppler-windows/releases/download/v23.11.0-0/Release-23.11.0-0.zip",
    "https://github.com/oschwartz10612/poppler-windows/releases/download/v23.07.0-0/Release-23.07.0-0.zip"
)

$zipFile = "$env:TEMP\poppler_release.zip"
$downloaded = $false

foreach ($url in $releases) {
    Write-Host "Mencoba download dari: $url" -ForegroundColor Yellow
    try {
        [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
        $wc = New-Object System.Net.WebClient
        $wc.DownloadFile($url, $zipFile)
        if ((Get-Item $zipFile).Length -gt 100000) {
            Write-Host "Download berhasil!" -ForegroundColor Green
            $downloaded = $true
            break
        }
    } catch {
        Write-Host "Gagal: $($_.Exception.Message)" -ForegroundColor Red
    }
}

if (-not $downloaded) {
    Write-Host "`nDownload otomatis gagal. Lakukan manual:" -ForegroundColor Red
    Write-Host "1. Buka: https://github.com/oschwartz10612/poppler-windows/releases"
    Write-Host "2. Unduh file ZIP Release terbaru"
    Write-Host "3. Ekstrak isinya ke C:\poppler\"
    Write-Host "   (Pastikan ada file: C:\poppler\bin\pdftotext.exe)"
    pause
    exit 1
}

# Ekstrak ZIP
Write-Host "`nMengekstrak ke $installDir ..." -ForegroundColor Yellow
if (Test-Path $installDir) { Remove-Item $installDir -Recurse -Force }
New-Item -ItemType Directory -Path $installDir -Force | Out-Null
Expand-Archive -Path $zipFile -DestinationPath "$env:TEMP\poppler_extracted" -Force

# Cari folder bin di dalam ZIP (strukturnya bisa berbeda tiap versi)
$pdftotext = Get-ChildItem "$env:TEMP\poppler_extracted" -Filter "pdftotext.exe" -Recurse | Select-Object -First 1
if (-not $pdftotext) {
    Write-Host "File pdftotext.exe tidak ditemukan dalam ZIP!" -ForegroundColor Red
    pause
    exit 1
}

# Salin semua isi folder bin ke C:\poppler\bin\
$sourceDir = $pdftotext.DirectoryName
New-Item -ItemType Directory -Path $binDir -Force | Out-Null
Copy-Item "$sourceDir\*" -Destination $binDir -Recurse -Force

# Verifikasi
if (Test-Path "$binDir\pdftotext.exe") {
    Write-Host "`n=== BERHASIL ===" -ForegroundColor Green
    Write-Host "pdftotext terinstall di: $binDir\pdftotext.exe" -ForegroundColor Green
    & "$binDir\pdftotext.exe" -v 2>&1 | Select-Object -First 3
    
    # Tambahkan ke PATH sistem (opsional)
    $currentPath = [Environment]::GetEnvironmentVariable("PATH", "Machine")
    if ($currentPath -notlike "*$binDir*") {
        try {
            [Environment]::SetEnvironmentVariable("PATH", "$currentPath;$binDir", "Machine")
            Write-Host "`nDitambahkan ke PATH sistem." -ForegroundColor Cyan
        } catch {
            Write-Host "`nTidak bisa ubah PATH (perlu Admin). Tidak apa-apa, sudah terdeteksi otomatis." -ForegroundColor Yellow
        }
    }
    
    Write-Host "`nMuat ulang halaman Impor RKAS di browser Anda." -ForegroundColor Cyan
} else {
    Write-Host "`nInstalasi gagal. Coba instalasi manual." -ForegroundColor Red
}

# Bersihkan file sementara
Remove-Item $zipFile -Force -ErrorAction SilentlyContinue
Remove-Item "$env:TEMP\poppler_extracted" -Recurse -Force -ErrorAction SilentlyContinue

pause
