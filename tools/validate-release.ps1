#Requires -Version 5.1
<#
.SYNOPSIS
  Pre-publish invariant checks for Variation Swatches for WooCommerce (catch accidental omissions before zip/GitHub).

.DESCRIPTION
  Fails fast if version alignment or hub bootstrap is missing from the production tree.
  Called automatically by publish-github-release.ps1; run standalone before manual zips too.

.EXAMPLE
  .\tools\validate-release.ps1
#>
[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'

$repoRoot  = Split-Path -Parent $PSScriptRoot
$pluginDir = Join-Path $repoRoot 'production\carbon-based-variation-swatches-for-woocommerce'
$mainPhp   = Join-Path $pluginDir 'carbon-based-variation-swatches-for-woocommerce.php'
$readme    = Join-Path $pluginDir 'readme.txt'

$failures = New-Object System.Collections.Generic.List[string]

function Add-Failure([string]$Message) {
    $failures.Add($Message) | Out-Null
}

Write-Host 'Validating Variation Swatches for WooCommerce release invariants...' -ForegroundColor Cyan

if (-not (Test-Path $mainPhp)) {
    Add-Failure 'Plugin main file missing.'
}
if (-not (Test-Path (Join-Path $pluginDir 'includes\cbs-plugins-hub\bootstrap.php'))) {
    Add-Failure 'Hub bootstrap missing: includes/cbs-plugins-hub/bootstrap.php'
}

if ((Test-Path $mainPhp) -and (Test-Path $readme)) {
    $header = Select-String -Path $mainPhp -Pattern '^\s*\*\s*Version:\s*(.+)$' | Select-Object -First 1
    $stable = Select-String -Path $readme -Pattern '^Stable tag:\s*(.+)$' | Select-Object -First 1
    if (-not $header) {
        Add-Failure 'Could not read Version from plugin header.'
    }
    elseif (-not $stable) {
        Add-Failure 'Could not read Stable tag from readme.txt.'
    }
    else {
        $ver = $header.Matches[0].Groups[1].Value.Trim()
        $tag = $stable.Matches[0].Groups[1].Value.Trim()
        if ($ver -ne $tag) {
            Add-Failure "Version mismatch: header ``$ver`` vs readme Stable tag ``$tag``"
        }
        else {
            Write-Host "Version aligned: $ver" -ForegroundColor DarkGray
        }
    }

    $mainContent = Get-Content -Path $mainPhp -Raw -Encoding UTF8
    if ($mainContent -notlike '*cbshub_plugins_hub_register(*') {
        Add-Failure 'Main plugin file does not call cbshub_plugins_hub_register().'
    }
}
elseif (-not (Test-Path $readme)) {
    Add-Failure 'readme.txt missing.'
}

if ($failures.Count -gt 0) {
    Write-Host ''
    Write-Host 'Release validation FAILED:' -ForegroundColor Red
    foreach ($item in $failures) {
        Write-Host "  - $item" -ForegroundColor Red
    }
    Write-Host ''
    Write-Host 'Fix the issues above before publishing.' -ForegroundColor Yellow
    exit 1
}

Write-Host 'Release validation passed.' -ForegroundColor Green
exit 0
