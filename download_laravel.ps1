$url = "https://github.com/laravel/laravel/archive/refs/tags/v11.0.0.zip"
$zipFile = "laravel.zip"
$tempDir = "temp_laravel"

Write-Host "Downloading Laravel 11..."
Invoke-WebRequest -Uri $url -OutFile $zipFile

Write-Host "Extracting..."
Expand-Archive -Path $zipFile -DestinationPath $tempDir -Force

Write-Host "Copying files to laravel-app..."
# Copy contents from the extracted folder into our laravel-app
Copy-Item -Path "$tempDir\laravel-11.0.0\*" -Destination "laravel-app" -Recurse -Force

Write-Host "Cleaning up..."
Remove-Item $zipFile -Force
Remove-Item $tempDir -Recurse -Force

Write-Host "DONE."
