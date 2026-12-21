$ErrorActionPreference = 'Stop'
$php = 'C:\xampp\php\php.exe'
if (-not (Test-Path -LiteralPath $php -PathType Leaf)) {
    throw 'XAMPP PHP was not found at C:\xampp\php\php.exe.'
}

$fullName = Read-Host 'Full name'
$username = Read-Host 'CMS username'
$email = Read-Host 'CMS email'
$password = Read-Host 'CMS password' -AsSecureString
$confirmation = Read-Host 'Confirm CMS password' -AsSecureString

$passwordPointer = [IntPtr]::Zero
$confirmationPointer = [IntPtr]::Zero
try {
    $passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($password)
    $confirmationPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($confirmation)
    $payload = @{
        full_name = $fullName
        username = $username
        email = $email
        password = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
        confirmation = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmationPointer)
    } | ConvertTo-Json -Compress
    $encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($payload))
    $encoded | & $php (Join-Path $PSScriptRoot 'create_super_admin.php')
    $result = $LASTEXITCODE
} finally {
    if ($passwordPointer -ne [IntPtr]::Zero) {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    }
    if ($confirmationPointer -ne [IntPtr]::Zero) {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmationPointer)
    }
    $password.Dispose()
    $confirmation.Dispose()
    $payload = $null
    $encoded = $null
}
exit $result
