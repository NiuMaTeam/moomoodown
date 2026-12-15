[CmdletBinding()]
param(
    [Parameter(Position = 0)]
    [ValidateSet('menu', 'all', 'list', 'help')]
    [string]$Action = 'menu',
    [Parameter(Position = 1, ValueFromRemainingArguments)]
    [string[]]$Project
)

$ErrorActionPreference = 'Stop'
$Root = $PSScriptRoot

# Add projects with non-standard commands here. Path is the folder name.
$Overrides = @{
    'moodownApi' = @{ Command = 'php windows.php'; Port = 8787 }
}

function Get-PackageManager([string]$Path) {
    if (Test-Path (Join-Path $Path 'pnpm-lock.yaml')) { return 'pnpm' }
    if (Test-Path (Join-Path $Path 'yarn.lock')) { return 'yarn' }
    if (Test-Path (Join-Path $Path 'bun.lockb')) { return 'bun' }
    return 'npm'
}

function Find-Projects {
    $result = [System.Collections.Generic.List[object]]::new()
    foreach ($dir in Get-ChildItem -LiteralPath $Root -Directory) {
        $path = $dir.FullName
        $command = $null; $type = $null; $port = $null
        if ($Overrides.ContainsKey($dir.Name)) {
            $command = $Overrides[$dir.Name].Command; $port = $Overrides[$dir.Name].Port; $type = 'custom'
        } elseif (Test-Path (Join-Path $path 'package.json')) {
            $package = Get-Content -Raw -LiteralPath (Join-Path $path 'package.json') | ConvertFrom-Json
            $script = if ($package.scripts.dev) { 'dev' } elseif ($package.scripts.start) { 'start' } else { $null }
            if ($script) {
                $manager = Get-PackageManager $path
                $command = if ($manager -eq 'npm') { "npm run $script" } else { "$manager $script" }
                $type = "Node/$manager"
            }
        } elseif (Test-Path (Join-Path $path 'windows.php')) { $command = 'php windows.php'; $type = 'PHP/webman'
        } elseif (Test-Path (Join-Path $path 'artisan')) { $command = 'php artisan serve'; $type = 'PHP/Laravel'
        } elseif (Test-Path (Join-Path $path 'manage.py')) { $command = 'python manage.py runserver'; $type = 'Python/Django'
        } elseif (Test-Path (Join-Path $path 'docker-compose.yml')) { $command = 'docker compose up'; $type = 'Docker Compose'
        } elseif (Get-ChildItem -LiteralPath $path -Filter '*.sln' -File -ErrorAction SilentlyContinue) { $command = 'dotnet run'; $type = '.NET'
        } elseif (Test-Path (Join-Path $path 'pom.xml')) { $command = 'mvn spring-boot:run'; $type = 'Maven'
        } elseif (Test-Path (Join-Path $path 'gradlew.bat')) { $command = '.\gradlew.bat bootRun'; $type = 'Gradle' }
        if ($command) {
            $result.Add([pscustomobject]@{ Name = $dir.Name; Type = $type; Command = $command; Port = $port; Path = $path })
        }
    }
    return $result
}

function Show-Projects($Items) {
    Write-Host "`nDiscovered projects:" -ForegroundColor Cyan
    $i = 1
    foreach ($item in $Items) {
        $portText = if ($item.Port) { "  :$($item.Port)" } else { '' }
        Write-Host ('  [{0}] {1,-22} {2,-16} {3}{4}' -f $i, $item.Name, $item.Type, $item.Command, $portText)
        $i++
    }
    Write-Host ''
}

function Start-OneProject($Item) {
    Write-Host "[START] $($Item.Name) -> $($Item.Command)" -ForegroundColor Green
    $escapedPath = $Item.Path.Replace("'", "''")
    $escapedCommand = $Item.Command.Replace("'", "''")
    $title = $Item.Name.Replace("'", "''")
    $launch = "Set-Location -LiteralPath '$escapedPath'; `$Host.UI.RawUI.WindowTitle='$title'; $escapedCommand"
    Start-Process powershell.exe -WorkingDirectory $Item.Path -ArgumentList @('-NoExit', '-NoLogo', '-Command', $launch) | Out-Null
}

function Show-Help {
    Write-Host @'
Universal project launcher

  Double-click start-dev.bat       Interactive menu
  start-dev.bat all                Start all projects
  start-dev.bat list               List discovered projects
  start-dev.bat all moodown        Start named project(s) only

Auto-detects Node, webman, Laravel, Django, Docker Compose, .NET, Maven and Gradle.
Configure non-standard commands in $Overrides near the top of start-projects.ps1.
'@
}

$items = @(Find-Projects)
if ($items.Count -eq 0) { Write-Error "No runnable project found under $Root"; exit 1 }
if ($Action -eq 'help') { Show-Help; exit 0 }
if ($Action -eq 'list') { Show-Projects $items; exit 0 }

if ($Project.Count -gt 0) {
    $wanted = $Project | ForEach-Object { $_.ToLowerInvariant() }
    $selected = @($items | Where-Object { $wanted -contains $_.Name.ToLowerInvariant() })
    $missing = @($Project | Where-Object { $name = $_; -not ($items | Where-Object Name -IEq $name) })
    if ($missing.Count) { Write-Error "Project not found: $($missing -join ', ')"; exit 1 }
} elseif ($Action -eq 'all') {
    $selected = $items
} else {
    Show-Projects $items
    $answer = Read-Host 'Enter numbers/names (comma separated), Enter=all, q=quit'
    if ($answer -eq 'q') { exit 0 }
    if ([string]::IsNullOrWhiteSpace($answer)) { $selected = $items }
    else {
        $selected = [System.Collections.Generic.List[object]]::new()
        foreach ($token in ($answer -split '[, ]+' | Where-Object { $_ })) {
            if ($token -match '^\d+$' -and [int]$token -ge 1 -and [int]$token -le $items.Count) {
                $selected.Add($items[[int]$token - 1])
            } else {
                $match = $items | Where-Object Name -IEq $token | Select-Object -First 1
                if ($match) { $selected.Add($match) } else { Write-Warning "Ignored unknown project: $token" }
            }
        }
    }
}

foreach ($item in @($selected)) { Start-OneProject $item }
Write-Host "`nStarted $(@($selected).Count) project(s). Close a project window to stop it." -ForegroundColor Cyan
