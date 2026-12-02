$ErrorActionPreference = 'Stop'

$root = $PSScriptRoot
$devicesFile = Join-Path $root 'student-devices.csv'
$connector = Join-Path $root 'realand-student-connector.ps1'

if (-not (Test-Path -LiteralPath $devicesFile)) {
    throw 'Missing student-devices.csv.'
}

$devices = @(Import-Csv -LiteralPath $devicesFile)
if ($devices.Count -eq 0) {
    throw 'No device rows found in student-devices.csv.'
}

$receiverIds = [Collections.Generic.HashSet[string]]::new([StringComparer]::Ordinal)
foreach ($device in $devices) {
    $receiverSn = [string]$device.ReceiverSN
    if (-not $receiverSn) {
        throw "A device row has no ReceiverSN. Check student-devices.csv."
    }
    if (-not $receiverIds.Add($receiverSn)) {
        throw "Duplicate ReceiverSN found: $receiverSn"
    }

    Start-Process -FilePath 'powershell.exe' -WorkingDirectory $root -ArgumentList @(
        '-NoExit',
        '-NoProfile',
        '-ExecutionPolicy', 'Bypass',
        '-File', $connector,
        '-ReceiverSN', $receiverSn
    )

    Write-Host "Started $($device.Name) in its own connector window (receiver $receiverSn)."
}

Write-Host 'Each clock now reads and uploads independently. Keep all three connector windows open.'
