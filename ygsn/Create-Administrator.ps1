$ErrorActionPreference = 'Stop'
$email = Read-Host 'Administrator email'
$name = Read-Host 'Administrator name'
$secret = Read-Host 'Choose a password (12 to 72 bytes)' -AsSecureString
$credential = [pscredential]::new($email, $secret)
$OutputEncoding = [Text.UTF8Encoding]::new($false)
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (!$php) { $php = 'C:/xampp/php/php.exe' }
$credential.GetNetworkCredential().Password | & $php (Join-Path $PSScriptRoot 'manage-account.php') admin $email $name
if ($LASTEXITCODE -ne 0) { throw 'Administrator creation failed.' }
