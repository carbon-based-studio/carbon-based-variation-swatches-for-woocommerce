#Requires -Version 5.1
<#
.SYNOPSIS
  Build Variation Swatches for WooCommerce release zip, push main (optional), and publish GitHub Release.

.DESCRIPTION
  Used by developers and Cursor agents to publish carbon-based-studio/carbon-based-variation-swatches-for-woocommerce.
  Requires GitHub CLI auth: run `gh auth login` once, or set GH_TOKEN (repo scope).

.PARAMETER Version
  Semver tag without leading v (e.g. 1.0.0). Default: read from plugin header.

.PARAMETER SkipPush
  Build zip and create/update release only; do not git push.

.PARAMETER SkipRelease
  Build zip and git push only; do not create GitHub Release.

.PARAMETER SkipCiWait
  Do not wait for CI after push. Default is to wait for PHP Lint, PHPCS, PHPStan, PHPUnit, Plugin Check, and Compatibility, and fail if any is red.

.PARAMETER Notes
  Release notes body (markdown). Default: short auto summary.

.PARAMETER AllowHiddenCatalog
  Publish even if this plugin's hub catalog row is hidden or missing its product / guide link.

.PARAMETER AllowStaleHub
  Publish even if the bundled hub is older than canonical cbs-plugins-hub/VERSION.
.EXAMPLE
  .\tools\publish-github-release.ps1

.EXAMPLE
  .\tools\publish-github-release.ps1 -Version 1.0.1 -Notes "Bug fixes."
#>
[CmdletBinding()]
param(
    [string] $Version = '',
    [switch] $SkipPush,
    [switch] $SkipRelease,
    [switch] $SkipCiWait,
    [switch] $AllowHiddenCatalog,
    [switch] $AllowStaleHub,
    [switch] $AllowUnverifiedCatalogUrls,
    [string] $Notes = ''
)

$ErrorActionPreference = 'Stop'

$repoRoot   = Split-Path -Parent $PSScriptRoot
$pluginDir  = Join-Path $repoRoot 'production\carbon-based-variation-swatches-for-woocommerce'
$mainPhp    = Join-Path $pluginDir 'carbon-based-variation-swatches-for-woocommerce.php'
$zipName    = 'carbon-based-variation-swatches-for-woocommerce.zip'
$zipPath    = Join-Path (Join-Path $repoRoot 'production') $zipName
$zipRoot    = 'carbon-based-variation-swatches-for-woocommerce'
$mainEntry  = "$zipRoot/carbon-based-variation-swatches-for-woocommerce.php"
$ghRepo     = 'carbon-based-studio/carbon-based-variation-swatches-for-woocommerce'

function Write-Step([string]$Message) {
    Write-Host "==> $Message" -ForegroundColor Cyan
}

function Ensure-GhAuth {
    $gh = Get-Command gh -ErrorAction SilentlyContinue
    if (-not $gh) {
        throw 'GitHub CLI (gh) is not installed. Install: winget install GitHub.cli'
    }

    if ($env:GH_TOKEN) {
        Write-Step 'Using GH_TOKEN from environment.'
        return
    }

    & gh auth status 2>&1 | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw @(
            'GitHub CLI is not authenticated (git push may still work; releases need gh or GH_TOKEN).'
            'One-time setup (pick one):'
            '  1. Run: gh auth login   (browser; scopes: repo)'
            '  2. Set GH_TOKEN in Cursor / system env (fine-grained PAT: Contents read/write, Metadata read)'
            'Then re-run: .\tools\publish-github-release.ps1 -SkipPush'
            'See Carbon Based Studio/CBS-GITHUB-RELEASES.md'
        ) -join "`n"
    }
}

function Get-PluginVersion {
    if (-not (Test-Path $mainPhp)) {
        throw "Plugin main file not found: $mainPhp"
    }
    $line = Select-String -Path $mainPhp -Pattern '^\s*\*\s*Version:\s*(.+)$' | Select-Object -First 1
    if (-not $line) {
        throw 'Could not read Version from plugin header.'
    }
    return $line.Matches[0].Groups[1].Value.Trim()
}

function Build-ReleaseZip {
    Write-Step "Building $zipName"

    if (Test-Path $zipPath) {
        Remove-Item $zipPath -Force
    }

    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem

    $excludeDirs = @('.git', 'node_modules', 'vendor', '.cursor')
    $zip = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)

    try {
        $files = Get-ChildItem -Path $pluginDir -Recurse -File | Where-Object {
            $rel = $_.FullName.Substring($pluginDir.Length + 1)
            $skip = $false
            foreach ($d in $excludeDirs) {
                if ($rel -like "$d*") { $skip = $true; break }
            }
            -not $skip -and $_.Extension -ne '.zip'
        }

        foreach ($file in $files) {
            $relative = $file.FullName.Substring($pluginDir.Length + 1).Replace('\', '/')
            [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $file.FullName, "$zipRoot/$relative")
        }
    }
    finally {
        $zip.Dispose()
    }

    $check = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
    try {
        $entries = @($check.Entries | ForEach-Object { $_.FullName.Replace('\', '/') })
    }
    finally {
        $check.Dispose()
    }

    if ($entries -notcontains $mainEntry) {
        throw "Zip validation failed: missing $mainEntry"
    }
    $badNested = "$zipRoot/$zipRoot/carbon-based-variation-swatches-for-woocommerce.php"
    if ($entries -contains $badNested) {
        throw 'Zip validation failed: double-nested plugin folder.'
    }

    $sizeKb = [math]::Round((Get-Item $zipPath).Length / 1KB, 1)
    Write-Host "Built $zipPath ($sizeKb KB, $($entries.Count) files)" -ForegroundColor Green
}

function Push-MainIfNeeded {
    if ($SkipPush) {
        Write-Step 'SkipPush: not pushing git.'
        return
    }

    Push-Location $repoRoot
    try {
        $branch = (git rev-parse --abbrev-ref HEAD).Trim()
        if ($branch -ne 'main') {
            throw "Expected branch main; on $branch"
        }

        if (git status --porcelain) {
            throw 'Working tree has uncommitted changes. Commit first, then re-run.'
        }

        Write-Step 'Fetching origin'
        git fetch origin

        $local = (git rev-parse HEAD).Trim()
        $remote = (git rev-parse origin/main).Trim()
        if ($local -eq $remote) {
            Write-Host 'main is already up to date with origin/main.' -ForegroundColor DarkGray
            return
        }

        Write-Step 'Pushing main to origin'
        git push origin main
    }
    finally {
        Pop-Location
    }
}

function Publish-GhRelease([string]$TagVersion, [string]$Body) {
    Ensure-GhAuth

    $tag = "v$TagVersion"
    Write-Step "Publishing GitHub release $tag on $ghRepo"

    $prevEap = $ErrorActionPreference
    $ErrorActionPreference = 'SilentlyContinue'
    $null = & gh release view $tag --repo $ghRepo 2>&1
    $releaseExists = ($LASTEXITCODE -eq 0)
    $ErrorActionPreference = $prevEap

    if ($releaseExists) {
        Write-Host "Release $tag exists; uploading asset (clobber)." -ForegroundColor Yellow
        & gh release upload $tag $zipPath --repo $ghRepo --clobber
        if ($LASTEXITCODE -ne 0) {
            throw "gh release upload failed (exit $LASTEXITCODE)"
        }
    }
    else {
        if ($Body -eq '') {
            $Body = "Release $TagVersion - Carbon Based Studio Variation Swatches for WooCommerce."
        }
        & gh release create $tag $zipPath `
            --repo $ghRepo `
            --title $tag `
            --notes $Body
        if ($LASTEXITCODE -ne 0) {
            throw "gh release create failed (exit $LASTEXITCODE)"
        }
    }

    $url = & gh release view $tag --repo $ghRepo --json url -q .url
    Write-Host "Release: $url" -ForegroundColor Green
}

function Wait-ForGitHubActions {
    if ($SkipCiWait) {
        Write-Step 'SkipCiWait: not waiting for GitHub Actions.'
        return
    }

    Ensure-GhAuth

    Push-Location $repoRoot
    try {
        $sha = (git rev-parse HEAD).Trim()
        git fetch origin 2>&1 | Out-Null
        $originMain = (git rev-parse origin/main).Trim()
        if ($sha -ne $originMain) {
            if ($SkipPush) {
                Write-Host 'SkipPush: HEAD is not origin/main; skipping CI wait.' -ForegroundColor Yellow
                return
            }
            throw "HEAD $sha is not origin/main $originMain. Push before waiting for CI."
        }
    }
    finally {
        Pop-Location
    }

    $waiter = Join-Path $PSScriptRoot 'wait-github-ci.ps1'
    if (-not (Test-Path $waiter)) {
        throw "Missing CI waiter: $waiter"
    }
    & $waiter -Repo $ghRepo -Sha $sha
    if ($LASTEXITCODE -ne 0) {
        throw "GitHub Actions failed or timed out (exit $LASTEXITCODE). Fix CI, commit, and re-run publish. Do not treat the release as done."
    }
}

if ($Version -eq '') {
    $Version = Get-PluginVersion
}

Write-Host "Variation Swatches for WooCommerce publish - version $Version" -ForegroundColor White

& (Join-Path $PSScriptRoot 'validate-release.ps1')
if ($LASTEXITCODE -ne 0) {
    throw 'Release validation failed. Fix invariants before publishing.'
}

$hubCheck = Join-Path (Split-Path -Parent $repoRoot) 'tools\check-hub-catalog.ps1'
if (Test-Path $hubCheck) {
    & $hubCheck -PluginDir $pluginDir -AllowHiddenCatalog:$AllowHiddenCatalog -AllowStaleHub:$AllowStaleHub -AllowUnverifiedCatalogUrls:$AllowUnverifiedCatalogUrls
    if ($LASTEXITCODE -ne 0) {
        throw 'Hub catalog check failed (see above). Fix the catalog or hub, or re-run with -AllowHiddenCatalog / -AllowStaleHub / -AllowUnverifiedCatalogUrls if intentional.'
    }
}
else {
    Write-Host "Hub catalog check skipped (not found: $hubCheck)" -ForegroundColor Yellow
}
Build-ReleaseZip
Push-MainIfNeeded
Wait-ForGitHubActions

if (-not $SkipRelease) {
    Publish-GhRelease -TagVersion $Version -Body $Notes
}

Write-Host 'Done.' -ForegroundColor Green
