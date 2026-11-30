$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'

$projectRoot = Split-Path -Parent $PSScriptRoot
$phpCommand = Get-Command php.exe -ErrorAction SilentlyContinue
$phpPath = if ($phpCommand) { $phpCommand.Source } elseif (Test-Path 'C:\xampp\php\php.exe') { 'C:\xampp\php\php.exe' } else { $null }
if (-not $phpPath) {
    throw 'PHP CLI was not found. Install PHP 8.0+ or add php.exe to PATH.'
}
if (-not (Get-Command curl.exe -ErrorAction SilentlyContinue)) {
    throw 'curl.exe is required to exercise the multipart photo upload.'
}

$tempRoot = Join-Path $env:TEMP ('campus-lost-found-test-' + [Guid]::NewGuid().ToString('N'))
$testApp = Join-Path $tempRoot 'app'
$server = $null
$testCount = 0

function Assert-Test {
    param([bool] $Condition, [string] $Name)
    if (-not $Condition) {
        throw "FAIL: $Name"
    }
    $script:testCount += 1
    Write-Host "PASS: $Name"
}

function Get-CsrfToken {
    param([string] $Html)
    $match = [regex]::Match($Html, 'name="csrf_token"\s+value="([^"]+)"')
    if (-not $match.Success) {
        throw 'Could not find the CSRF token in the page.'
    }
    return $match.Groups[1].Value
}

try {
    New-Item -ItemType Directory -Force -Path $testApp | Out-Null
    Get-ChildItem -Force -Path $projectRoot | Copy-Item -Destination $testApp -Recurse -Force

    $listener = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback, 0)
    $listener.Start()
    $port = $listener.LocalEndpoint.Port
    $listener.Stop()

    $stdout = Join-Path $tempRoot 'server.out.log'
    $stderr = Join-Path $tempRoot 'server.err.log'
    $server = Start-Process -FilePath $phpPath `
        -ArgumentList @('-S', "127.0.0.1:$port", '-t', "`"$testApp`"") `
        -WorkingDirectory $testApp -PassThru -WindowStyle Hidden `
        -RedirectStandardOutput $stdout -RedirectStandardError $stderr
    $baseUrl = "http://127.0.0.1:$port"
    $baseUri = [Uri] $baseUrl
    $session = New-Object Microsoft.PowerShell.Commands.WebRequestSession

    $ready = $false
    for ($attempt = 0; $attempt -lt 30; $attempt++) {
        if ($server.HasExited) {
            $details = if (Test-Path $stderr) { Get-Content $stderr -Raw } else { '' }
            throw "The PHP test server stopped unexpectedly. $details"
        }
        try {
            $publicPage = Invoke-WebRequest -Uri $baseUrl -WebSession $session -UseBasicParsing -TimeoutSec 2
            $ready = $publicPage.StatusCode -eq 200
            break
        } catch {
            Start-Sleep -Milliseconds 250
        }
    }
    Assert-Test $ready 'Public board loads successfully'
    Assert-Test ($publicPage.Content.Contains('Nothing on the board just yet.')) 'New board displays an empty state'

    $setupPage = Invoke-WebRequest -Uri "$baseUrl/setup.php" -WebSession $session -UseBasicParsing
    $csrf = Get-CsrfToken $setupPage.Content
    $weakPasswordPage = Invoke-WebRequest -Uri "$baseUrl/setup.php" -Method Post -WebSession $session -UseBasicParsing -Body @{
        csrf_token = $csrf
        username = 'qa-admin'
        password = 'short'
        confirm_password = 'short'
    }
    Assert-Test ($weakPasswordPage.Content.Contains('at least 12 characters')) 'Setup rejects a weak admin password'

    $setupPage = Invoke-WebRequest -Uri "$baseUrl/setup.php" -WebSession $session -UseBasicParsing
    $csrf = Get-CsrfToken $setupPage.Content
    $createdPage = Invoke-WebRequest -Uri "$baseUrl/setup.php" -Method Post -WebSession $session -UseBasicParsing -Body @{
        csrf_token = $csrf
        username = 'qa-admin'
        password = 'TestCampus2026!'
        confirm_password = 'TestCampus2026!'
    }
    Assert-Test ($createdPage.Content.Contains('Your admin account is ready')) 'Admin account is created on first setup'

    $lockedSetup = Invoke-WebRequest -Uri "$baseUrl/setup.php" -WebSession $session -UseBasicParsing
    Assert-Test ($lockedSetup.Content.Contains('Good to see you.')) 'Setup is locked after account creation'

    $loginPage = Invoke-WebRequest -Uri "$baseUrl/admin.php" -WebSession $session -UseBasicParsing
    $csrf = Get-CsrfToken $loginPage.Content
    $badLogin = Invoke-WebRequest -Uri "$baseUrl/admin.php" -Method Post -WebSession $session -UseBasicParsing -Body @{
        csrf_token = $csrf
        action = 'login'
        username = 'qa-admin'
        password = 'incorrect-password'
    }
    Assert-Test ($badLogin.Content.Contains('Please try again.')) 'Invalid credentials are rejected'

    $csrf = Get-CsrfToken $badLogin.Content
    $dashboard = Invoke-WebRequest -Uri "$baseUrl/admin.php" -Method Post -WebSession $session -UseBasicParsing -Body @{
        csrf_token = $csrf
        action = 'login'
        username = 'qa-admin'
        password = 'TestCampus2026!'
    }
    Assert-Test ($dashboard.Content.Contains('The community board')) 'Valid admin credentials open the dashboard'

    $imagePath = Join-Path $tempRoot 'test.png'
    $pngBytes = [Convert]::FromBase64String('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jS5kAAAAASUVORK5CYII=')
    [IO.File]::WriteAllBytes($imagePath, $pngBytes)
    $badImagePath = Join-Path $tempRoot 'not-an-image.txt'
    [IO.File]::WriteAllText($badImagePath, 'This is not an image.')

    $sessionCookie = $session.Cookies.GetCookies($baseUri) | Where-Object { $_.Name -eq 'PHPSESSID' } | Select-Object -First 1
    if (-not $sessionCookie) {
        throw 'The admin session cookie was not created.'
    }
    $cookieHeader = "$($sessionCookie.Name)=$($sessionCookie.Value)"
    $csrf = Get-CsrfToken $dashboard.Content

    $invalidUpload = & curl.exe -sS -b $cookieHeader `
        -F "csrf_token=$csrf" -F 'action=add_item' `
        -F 'title=Invalid photo test' -F 'category=Other' -F 'type=found' `
        -F 'location=Test building' -F "date_found=$(Get-Date -Format 'yyyy-MM-dd')" `
        -F 'description=This upload should be rejected.' `
        -F "image=@$badImagePath;type=text/plain" "$baseUrl/admin.php"
    if ($LASTEXITCODE -ne 0) { throw 'curl.exe failed while testing invalid upload validation.' }
    $invalidUpload = $invalidUpload -join "`n"
    if (-not $invalidUpload.Contains('Upload a JPG, PNG, or WebP image.')) {
        throw "Invalid upload response did not contain the expected validation error: $invalidUpload"
    }
    Assert-Test $true 'Non-image uploads are rejected'

    $published = & curl.exe -sS -L -b $cookieHeader `
        -F "csrf_token=$csrf" -F 'action=add_item' `
        -F 'title=QA water bottle' -F 'category=Bags' -F 'type=found' `
        -F 'location=Library, second floor' -F "date_found=$(Get-Date -Format 'yyyy-MM-dd')" `
        -F 'description=Silver bottle found near the study tables.' `
        -F "image=@$imagePath;type=image/png" "$baseUrl/admin.php"
    if ($LASTEXITCODE -ne 0) { throw 'curl.exe failed while testing a valid image upload.' }
    $published = $published -join "`n"
    Assert-Test ($published.Contains('The item is now visible to everyone on campus.')) 'Valid item and photo are published'

    $publicPage = Invoke-WebRequest -Uri $baseUrl -WebSession $session -UseBasicParsing
    Assert-Test ($publicPage.Content.Contains('QA water bottle')) 'Published item appears on the public board'
    $imageMatch = [regex]::Match($publicPage.Content, 'src="image\.php\?name=([a-f0-9]{32}\.png)"')
    Assert-Test $imageMatch.Success 'Public listing includes its uploaded photo'
    $savedImage = Join-Path (Join-Path $tempRoot 'campus-lost-found-data\uploads') $imageMatch.Groups[1].Value
    Assert-Test (Test-Path -LiteralPath $savedImage) 'Uploaded photo is saved in the uploads folder'
    $imageResponse = Invoke-WebRequest -Uri "$baseUrl/image.php?name=$($imageMatch.Groups[1].Value)" -WebSession $session -UseBasicParsing
    Assert-Test ($imageResponse.Headers['Content-Type'] -like 'image/png*') 'Persistent photo endpoint serves the image type'

    $dashboard = Invoke-WebRequest -Uri "$baseUrl/admin.php" -WebSession $session -UseBasicParsing
    $resolveMatch = [regex]::Match($dashboard.Content, 'name="action" value="resolve_item"\s*/?>\s*<input[^>]*name="item_id" value="([^"]+)"')
    if (-not $resolveMatch.Success) {
        throw 'Could not find the published item in the staff dashboard.'
    }
    $itemId = $resolveMatch.Groups[1].Value
    $csrf = Get-CsrfToken $dashboard.Content
    $claimedPage = Invoke-WebRequest -Uri "$baseUrl/admin.php" -Method Post -WebSession $session -UseBasicParsing -Body @{
        csrf_token = $csrf
        action = 'resolve_item'
        item_id = $itemId
    }
    Assert-Test ($claimedPage.Content.Contains('Claimed')) 'Staff can mark an item claimed'
    $publicPage = Invoke-WebRequest -Uri $baseUrl -WebSession $session -UseBasicParsing
    Assert-Test (-not $publicPage.Content.Contains('QA water bottle')) 'Claimed item is removed from the public board'

    $csrf = Get-CsrfToken $claimedPage.Content
    $deletedPage = Invoke-WebRequest -Uri "$baseUrl/admin.php" -Method Post -WebSession $session -UseBasicParsing -Body @{
        csrf_token = $csrf
        action = 'delete_item'
        item_id = $itemId
    }
    Assert-Test (-not (Test-Path -LiteralPath $savedImage)) 'Removing an item deletes its photo'
    Assert-Test (-not $deletedPage.Content.Contains('QA water bottle')) 'Staff can remove an item from the board'

    $csrf = Get-CsrfToken $deletedPage.Content
    $null = Invoke-WebRequest -Uri "$baseUrl/admin.php" -Method Post -WebSession $session -UseBasicParsing -Body @{
        csrf_token = $csrf
        action = 'logout'
    }
    $signedOut = Invoke-WebRequest -Uri "$baseUrl/admin.php" -WebSession $session -UseBasicParsing
    Assert-Test ($signedOut.Content.Contains('Sign in to add a new find')) 'Logout ends the admin session'

    Write-Host "`n$testCount end-to-end checks passed."
} catch {
    Write-Error $_
    if ($server -and (Test-Path (Join-Path $tempRoot 'server.err.log'))) {
        Get-Content (Join-Path $tempRoot 'server.err.log') -Tail 30 | Write-Host
    }
    exit 1
} finally {
    if ($server -and -not $server.HasExited) {
        Stop-Process -Id $server.Id -Force
    }
    if (Test-Path -LiteralPath $tempRoot) {
        Remove-Item -LiteralPath $tempRoot -Recurse -Force
    }
}
