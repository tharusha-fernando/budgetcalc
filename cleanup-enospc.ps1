$ErrorActionPreference = 'Continue'
$env:TEMP = 'D:\temp'
$env:TMP = 'D:\temp'

function Free-MB($letter) {
  $d = Get-PSDrive $letter
  return [math]::Round($d.Free / 1MB, 2)
}

Write-Host "=== BEFORE ==="
$beforeC = Free-MB C
$beforeD = Free-MB D
Write-Host "C FreeMB: $beforeC"
Write-Host "D FreeMB: $beforeD"

if (-not (Test-Path 'D:\temp')) {
  New-Item -ItemType Directory -Path 'D:\temp' -Force | Out-Null
}

$summary = @()

# 3) Clear Local Temp junk
$tempRoot = 'C:\Users\Admin\AppData\Local\Temp'
$patterns = @('ps-*.txt', 'php*', 'pest*', 'composer*', '*cursor*', '*.tmp', '*.log', '*.dmp')
$deletedCount = 0
$deletedBytes = [int64]0

if (Test-Path $tempRoot) {
  foreach ($pat in $patterns) {
    Get-ChildItem -Path $tempRoot -Filter $pat -File -Force -ErrorAction SilentlyContinue | ForEach-Object {
      try {
        $size = $_.Length
        Remove-Item -LiteralPath $_.FullName -Force -ErrorAction Stop
        $deletedCount++
        $deletedBytes += $size
      } catch {}
    }
  }
  Get-ChildItem -Path $tempRoot -Directory -Force -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -match '^(php|pest|composer|cursor|tmp)' } |
    ForEach-Object {
      try {
        $size = (Get-ChildItem $_.FullName -Recurse -Force -ErrorAction SilentlyContinue | Measure-Object -Property Length -Sum).Sum
        if ($null -eq $size) { $size = 0 }
        Remove-Item -LiteralPath $_.FullName -Recurse -Force -ErrorAction Stop
        $deletedCount++
        $deletedBytes += [int64]$size
      } catch {}
    }
}
$summary += "Temp junk: $deletedCount items, $([math]::Round($deletedBytes/1MB,2)) MB"

# 4) Laravel caches (keep .gitignore)
$laravelRoots = @(
  'd:\New folder (3)\Dbeeta\budgetbudget\storage\framework\cache',
  'd:\New folder (3)\Dbeeta\budgetbudget\storage\framework\views'
)
$laravelCount = 0
$laravelBytes = [int64]0
foreach ($root in $laravelRoots) {
  if (-not (Test-Path $root)) { continue }
  Get-ChildItem -Path $root -Recurse -Force -File -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -ne '.gitignore' } |
    ForEach-Object {
      try {
        $size = $_.Length
        Remove-Item -LiteralPath $_.FullName -Force -ErrorAction Stop
        $laravelCount++
        $laravelBytes += $size
      } catch {}
    }
}
$summary += "Laravel cache/views: $laravelCount files, $([math]::Round($laravelBytes/1MB,2)) MB"

# 5) Composer cache if huge
$composerCache = 'C:\Users\Admin\AppData\Local\Composer'
$composerCount = 0
$composerBytes = [int64]0
if (Test-Path $composerCache) {
  $composerSize = (Get-ChildItem $composerCache -Recurse -Force -File -ErrorAction SilentlyContinue | Measure-Object -Property Length -Sum).Sum
  if ($null -eq $composerSize) { $composerSize = 0 }
  $composerSizeMB = [math]::Round($composerSize / 1MB, 2)
  Write-Host "Composer cache size MB: $composerSizeMB"
  if ($composerSize -gt 50MB) {
    Get-ChildItem $composerCache -Force -ErrorAction SilentlyContinue | ForEach-Object {
      try {
        if (-not $_.PSIsContainer) {
          $composerBytes += $_.Length
          $composerCount++
        } else {
          $sub = (Get-ChildItem $_.FullName -Recurse -Force -File -ErrorAction SilentlyContinue | Measure-Object -Property Length -Sum).Sum
          if ($null -eq $sub) { $sub = 0 }
          $composerBytes += [int64]$sub
          $composerCount += @(Get-ChildItem $_.FullName -Recurse -Force -File -ErrorAction SilentlyContinue).Count
        }
        Remove-Item -LiteralPath $_.FullName -Force -Recurse -ErrorAction SilentlyContinue
      } catch {}
    }
  }
}
$summary += "Composer cache: $composerCount files, $([math]::Round($composerBytes/1MB,2)) MB"

$afterC = Free-MB C
$afterD = Free-MB D

Write-Host "=== AFTER ==="
Write-Host "C FreeMB: $afterC"
Write-Host "D FreeMB: $afterD"
Write-Host "=== SUMMARY ==="
$summary | ForEach-Object { Write-Host $_ }
Write-Host "C freed MB: $([math]::Round($afterC - $beforeC, 2))"

@"
BEFORE_C=$beforeC
BEFORE_D=$beforeD
AFTER_C=$afterC
AFTER_D=$afterD
$($summary -join "`n")
C_freed_MB=$([math]::Round($afterC - $beforeC, 2))
"@ | Set-Content -Path 'd:\New folder (3)\Dbeeta\budgetbudget\cleanup-report.txt' -Encoding UTF8
