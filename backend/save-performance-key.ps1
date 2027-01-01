$ErrorActionPreference = 'Stop'

$backendPath = Split-Path -Parent $PSCommandPath
$envPath = Join-Path $backendPath '.env'
$secureKey = Read-Host 'MERITLIVES SEO Performance API key (hidden)' -AsSecureString
$pointer = [IntPtr]::Zero
$key = $null

try {
    $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureKey)
    $key = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
    if ([string]::IsNullOrWhiteSpace($key) -or $key.Contains("`r") -or $key.Contains("`n")) {
        throw 'The key is empty or contains an invalid line break.'
    }

    $escaped = $key.Replace('\', '\\').Replace('"', '\"').Replace('$', '\$')
    $text = if (Test-Path -LiteralPath $envPath) { [IO.File]::ReadAllText($envPath) } else { '' }
    $lines = if ($text.Length -gt 0) { @($text -split "`r?`n") } else { @() }
    $settings = [ordered]@{
        'GOOGLE_PERFORMANCE_KEY' = '"' + $escaped + '"'
        'SEO_LIVE' = 'true'
    }
    foreach ($name in $settings.Keys) {
        $line = $name + '=' + $settings[$name]
        $found = $false
        for ($index = 0; $index -lt $lines.Count; $index++) {
            if ($lines[$index].StartsWith($name + '=', [StringComparison]::Ordinal)) {
                $lines[$index] = $line
                $found = $true
            }
        }
        if (-not $found) { $lines += $line }
    }
    [IO.File]::WriteAllText($envPath, (($lines -join [Environment]::NewLine) + [Environment]::NewLine), [Text.UTF8Encoding]::new($false))
    Write-Output 'Performance API key saved to backend/.env. Value was not displayed.'

    $originLine = $lines | Where-Object { $_ -match '^SEO_ORIGIN=' } | Select-Object -Last 1
    $origin = if ($originLine) { ($originLine -replace '^SEO_ORIGIN=', '').Trim('"') } else { 'https://meritlives.com' }
    $reportUrl = $origin.TrimEnd('/') + '/'
    $encodedUrl = [Uri]::EscapeDataString($reportUrl)
    $headers = @{ 'X-Goog-Api-Key' = $key }
    Write-Output 'Checking PageSpeed Insights (mobile and desktop)...'
    foreach ($strategy in @('mobile', 'desktop')) {
        try {
            $psiUrl = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=' + $encodedUrl + '&strategy=' + $strategy
            $psi = Invoke-RestMethod -Method Get -Uri $psiUrl -Headers $headers -TimeoutSec 60 -ErrorAction Stop
            $score = $psi.lighthouseResult.categories.performance.score
            if ($null -eq $score) { Write-Output ('PageSpeed ' + $strategy + ': API responded, performance score unavailable.') }
            else { Write-Output ('PageSpeed ' + $strategy + ' score: ' + [math]::Round($score * 100) + '/100') }
        } catch { Write-Output ('PageSpeed ' + $strategy + ': request failed; check API enablement, quota, and local network.') }
    }

    Write-Output 'Checking Chrome UX Report Core Web Vitals (mobile and desktop)...'
    foreach ($formFactor in @('PHONE', 'DESKTOP')) {
        $body = @{
            url = $reportUrl
            formFactor = $formFactor
            metrics = @('largest_contentful_paint', 'interaction_to_next_paint', 'cumulative_layout_shift')
        } | ConvertTo-Json -Depth 4 -Compress
        try {
            $crux = Invoke-RestMethod -Method Post -Uri 'https://chromeuxreport.googleapis.com/v1/records:queryRecord' -Headers $headers -ContentType 'application/json' -Body $body -TimeoutSec 30 -ErrorAction Stop
            $metrics = $crux.record.metrics
            $lcp = $metrics.largest_contentful_paint.percentiles.p75
            $inp = $metrics.interaction_to_next_paint.percentiles.p75
            $cls = $metrics.cumulative_layout_shift.percentiles.p75
            Write-Output ($formFactor + ' CrUX p75: LCP=' + $(if ($null -ne $lcp) { $lcp.ToString() + ' ms' } else { 'unavailable' }) + ', INP=' + $(if ($null -ne $inp) { $inp.ToString() + ' ms' } else { 'unavailable' }) + ', CLS=' + $(if ($null -ne $cls) { $cls.ToString() } else { 'unavailable' }))
        } catch {
            $status = $null
            if ($_.Exception.Response -and $_.Exception.Response.StatusCode) { $status = [int]$_.Exception.Response.StatusCode }
            if ($status -eq 404) { Write-Output ($formFactor + ' CrUX: no field data is available for this URL yet.') }
            else { Write-Output ($formFactor + ' CrUX: request failed; check API enablement, quota, and local network.') }
        }
    }
    Write-Output 'Open the local SEO dashboard and select Collect report to save the complete report.'
} finally {
    if ($pointer -ne [IntPtr]::Zero) { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer) }
    if ($secureKey) { $secureKey.Dispose() }
    $key = $null
}
