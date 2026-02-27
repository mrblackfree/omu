param(
    [int]$Start = 0,
    [int]$Limit = 0,
    [string]$Ids = '',
    [string]$Keyword = '',
    [switch]$Overwrite,
    [switch]$NoSkipExisting
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

if ([string]::IsNullOrWhiteSpace($env:GEMINI_API_KEY)) {
    Write-Error 'GEMINI_API_KEY is not set. Set it in environment first, then run again.'
    exit 1
}

$args = @()
if ($Start -gt 0) { $args += @('--start', $Start) }
if ($Limit -gt 0) { $args += @('--limit', $Limit) }
if (-not [string]::IsNullOrWhiteSpace($Ids)) { $args += @('--ids', $Ids) }
if (-not [string]::IsNullOrWhiteSpace($Keyword)) { $args += @('--keyword', $Keyword) }
if ($Overwrite.IsPresent) { $args += '--overwrite' }
if ($NoSkipExisting.IsPresent) { $args += '--no-skip-existing' }

Write-Output ("Running: node scripts/generate-subitem-thumbs-mcp.cjs " + ($args -join ' '))
node scripts/generate-subitem-thumbs-mcp.cjs @args
