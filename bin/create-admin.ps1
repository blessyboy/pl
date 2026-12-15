[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [ValidatePattern('^[^\s@]+@[^\s@]+\.[^\s@]+$')]
    [string]$Email,

    [string]$WampRoot = 'C:\wamp64',
    [string]$PhpExePath,
    [string]$DatabaseHost = '127.0.0.1',
    [string]$DatabasePort = '3306',
    [string]$DatabaseName = 'property_library',
    [string]$DatabaseUser = 'pl_local'
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

if (-not $PhpExePath) {
    $phpRoot = Join-Path $WampRoot 'bin\php'
    if (-not (Test-Path -LiteralPath $phpRoot)) {
        throw "Could not find WAMP PHP under $phpRoot. Pass -PhpExePath with the active php.exe path."
    }
    $candidate = Get-ChildItem -LiteralPath $phpRoot -Directory | ForEach-Object {
        if ($_.Name -match '^php(?<version>\d+\.\d+\.\d+)$') {
            $version = [version]$Matches.version
            if ($version -ge [version]'8.3.0') {
                $exe = Join-Path $_.FullName 'php.exe'
                if (Test-Path -LiteralPath $exe) {
                    [pscustomobject]@{ Version = $version; Path = $exe }
                }
            }
        }
    } | Sort-Object Version -Descending | Select-Object -First 1

    if (-not $candidate) {
        throw 'No PHP 8.3+ WAMP CLI was found. Install/select a supported PHP version or pass -PhpExePath.'
    }
    $PhpExePath = $candidate.Path
}
if (-not (Test-Path -LiteralPath $PhpExePath)) {
    throw "PHP executable not found: $PhpExePath"
}

$projectRoot = Split-Path -Parent $PSScriptRoot
$adminScript = Join-Path $PSScriptRoot 'create-admin.php'
$envFile = Join-Path $projectRoot '.env'
$localConfig = @{}
if (Test-Path -LiteralPath $envFile) {
    foreach ($line in Get-Content -LiteralPath $envFile) {
        if ($line -match '^([A-Z_]+)=(.*)$') {
            $localConfig[$Matches[1]] = $Matches[2]
        }
    }
}

$dbPasswordSecure = $null
$dbPassword = $localConfig['DB_PASSWORD']
if (-not $dbPassword) {
    $dbPasswordSecure = Read-Host "MySQL password for $DatabaseUser" -AsSecureString
    $dbPasswordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($dbPasswordSecure)
    try {
        $dbPassword = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($dbPasswordPointer)
    } finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($dbPasswordPointer)
    }
}
if ($localConfig.ContainsKey('DB_HOST') -and $localConfig['DB_HOST']) { $DatabaseHost = $localConfig['DB_HOST'] }
if ($localConfig.ContainsKey('DB_PORT') -and $localConfig['DB_PORT']) { $DatabasePort = $localConfig['DB_PORT'] }
if ($localConfig.ContainsKey('DB_NAME') -and $localConfig['DB_NAME']) { $DatabaseName = $localConfig['DB_NAME'] }
if ($localConfig.ContainsKey('DB_USER') -and $localConfig['DB_USER']) { $DatabaseUser = $localConfig['DB_USER'] }
$adminPasswordSecure = Read-Host 'New CMS administrator password' -AsSecureString
$exitCode = 1

try {
    $adminPasswordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($adminPasswordSecure)
    try {
        $env:PL_ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($adminPasswordPointer)
    } finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($adminPasswordPointer)
    }

    $env:DB_PASSWORD = $dbPassword
    $env:DB_HOST = $DatabaseHost
    $env:DB_PORT = $DatabasePort
    $env:DB_NAME = $DatabaseName
    $env:DB_USER = $DatabaseUser
    Push-Location $projectRoot
    try {
        & $PhpExePath $adminScript $Email
        $exitCode = $LASTEXITCODE
    } finally {
        Pop-Location
    }
} finally {
    Remove-Item Env:\DB_PASSWORD -ErrorAction SilentlyContinue
    Remove-Item Env:\PL_ADMIN_PASSWORD -ErrorAction SilentlyContinue
    if ($dbPasswordSecure) { $dbPasswordSecure.Dispose() }
    $adminPasswordSecure.Dispose()
}

if ($exitCode -ne 0) {
    throw "Administrator creation failed with exit code $exitCode. Check the selected PHP CLI and local database settings."
}
