$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$zipName = "ama_reserve_backup_$timestamp.zip"

Write-Host "Exporting database..."
docker compose exec db mysqldump -u root -proot amaclinic_mdbz2025 > dump.sql

Write-Host "Collecting files to archive..."

$files = Get-ChildItem -Recurse -File | Where-Object {
    $_.FullName -notmatch '\\backend\\vendor\\' -and
    $_.FullName -notmatch '\\backend\\node_modules\\' -and
    $_.FullName -notmatch '\\frontend\\node_modules\\' -and
    $_.FullName -notmatch '\\backend\\storage\\logs\\' -and
    $_.FullName -notmatch '\\backend\\storage\\framework\\' -and
    $_.FullName -notmatch '\\\.git\\' -and
    $_.Name -notmatch '\.zip$'
}

Write-Host "Creating zip archive..."
$files | Compress-Archive -DestinationPath $zipName

Write-Host "Cleaning up..."
Remove-Item dump.sql

Write-Host "✅ Backup completed: $zipName"