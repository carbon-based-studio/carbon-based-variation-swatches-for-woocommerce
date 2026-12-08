#Requires -Version 5.1
<#
.SYNOPSIS
  Wait until the six CBS GitHub publish checks are green on a commit â€” then exit immediately.

.DESCRIPTION
  Source of truth for agents and publish-github-release.ps1.

  GitHub workflow names are "PHP Lint", "PHPCS", â€¦ but check-run names are
  "php-lint / php-lint" or "compatibility / compatibility (latest)". Matching only the pretty names looks like CI never
  finished. This script accepts both, uses the full 40-char SHA, and polls
  immediately (no opening sleep).

.PARAMETER Repo
  owner/name (e.g. carbon-based-studio/carbon-based-menu-side-cart)

.PARAMETER Sha
  Commit SHA. Short SHAs are expanded. Default: git rev-parse HEAD

.PARAMETER TimeoutMinutes
  Fail if still pending after this many minutes (default 15).
#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string] $Repo,

    [string] $Sha = '',

    [int] $TimeoutMinutes = 15
)

$ErrorActionPreference = 'Stop'

$required = @('PHP Lint', 'PHPCS', 'PHPStan', 'PHPUnit', 'Plugin Check', 'Compatibility')

function ConvertTo-CbsCiName([string] $Raw) {
    $n = $Raw.Trim()
    if ($required -contains $n) {
        return $n
    }
    $l = $n.ToLowerInvariant()
    if ($l -match 'plugin[- ]?check') { return 'Plugin Check' }
    if ($l -match 'compatibility') { return 'Compatibility' }
    if ($l -match 'phpstan') { return 'PHPStan' }
    if ($l -match 'phpunit') { return 'PHPUnit' }
    if ($l -match 'php-lint' -or $l -match 'php lint') { return 'PHP Lint' }
    if ($l -match 'phpcs') { return 'PHPCS' }
    return $null
}

function Resolve-CbsFullSha([string] $RepoName, [string] $RawSha) {
    $s = $RawSha.Trim()
    if ($s -eq '') {
        $s = (git rev-parse HEAD).Trim()
    }
    if ($s.Length -ge 40) {
        return $s
    }
    $full = (& gh api "repos/$RepoName/commits/$s" --jq .sha).Trim()
    if (-not $full -or $full.Length -lt 40) {
        throw "Could not expand SHA '$RawSha' for $RepoName"
    }
    return $full
}

$Sha = Resolve-CbsFullSha -RepoName $Repo -RawSha $Sha
Write-Host "CBS CI wait: $Repo @ $Sha (up to $TimeoutMinutes min)" -ForegroundColor Cyan
Write-Host 'Matching workflow names (PHP Lint, Compatibility) and job names (php-lint / php-lint). First poll is immediate.' -ForegroundColor DarkGray

$deadline = (Get-Date).AddMinutes($TimeoutMinutes)
$poll = 0

while ((Get-Date) -lt $deadline) {
    $poll++
    $runsJson = & gh run list --repo $Repo --commit $Sha --limit 20 --json databaseId,status,conclusion,workflowName,url | Out-String
    if ($LASTEXITCODE -ne 0) {
        throw "gh run list failed (exit $LASTEXITCODE)"
    }

    $runs = @()
    $trimmed = $runsJson.Trim()
    if ($trimmed -ne '' -and $trimmed -ne '[]') {
        $parsed = $trimmed | ConvertFrom-Json
        if ($null -ne $parsed) {
            $runs = @($parsed)
        }
    }

    $byName = @{}
    $seenRaw = New-Object System.Collections.Generic.List[string]
    foreach ($run in $runs) {
        $nameValues = @($run.workflowName)
        if ($nameValues.Count -ne 1) {
            continue
        }
        $rawName = [string] $nameValues[0]
        $seenRaw.Add("$rawName ($($run.status)/$($run.conclusion))") | Out-Null
        $canon = ConvertTo-CbsCiName $rawName
        if (-not $canon) { continue }
        if (-not $byName.ContainsKey($canon)) {
            $byName[$canon] = $run
        }
    }

    $pending = New-Object System.Collections.Generic.List[string]
    $failed = New-Object System.Collections.Generic.List[string]

    foreach ($name in $required) {
        if (-not $byName.ContainsKey($name)) {
            $pending.Add($name) | Out-Null
            continue
        }
        $run = $byName[$name]
        if ($run.status -ne 'completed') {
            $pending.Add($name) | Out-Null
            continue
        }
        if ($run.conclusion -ne 'success') {
            $failed.Add("$name ($($run.conclusion))") | Out-Null
        }
    }

    if ($failed.Count -gt 0) {
        foreach ($name in $required) {
            if ($byName.ContainsKey($name) -and $byName[$name].status -eq 'completed' -and $byName[$name].conclusion -ne 'success') {
                Write-Host ""
                Write-Host "==== $name failed: $($byName[$name].url) ====" -ForegroundColor Red
                & gh run view $byName[$name].databaseId --repo $Repo --log-failed
            }
        }
        Write-Host 'CBS CI FAILED' -ForegroundColor Red
        exit 1
    }

    if ($pending.Count -eq 0) {
        Write-Host "CBS CI ALL GREEN (poll $poll)" -ForegroundColor Green
        exit 0
    }

    $seenText = if ($seenRaw.Count -gt 0) { $seenRaw -join '; ' } else { '(no runs listed yet)' }
    Write-Host ("Waiting on: " + ($pending -join ', ') + " | seen: $seenText") -ForegroundColor DarkGray
    Start-Sleep -Seconds 8
}

Write-Host "CBS CI TIMEOUT after $TimeoutMinutes minutes on $Sha" -ForegroundColor Red
exit 2
