#Requires -Version 5.1
<#
.SYNOPSIS
    Instalador asistido: Sony Xperia Z4 Tablet (SGP712 / SGP771) -> LineageOS 19.1 (Android 12).

.DESCRIPTION
    Detecta la tableta, identifica el modelo, verifica controladores, ADB, Fastboot,
    archivos y hashes, hace copia de seguridad y GUIA la instalacion.

    NUNCA ejecuta por su cuenta: desbloqueo del bootloader, borrado, formateo,
    flasheo de imagenes ni instalacion de la ROM. Cada una de esas operaciones exige:
      1) modelo validado en ese mismo momento (ADB o Fastboot),
      2) archivos validados para ESE modelo (nombre + updater-script de la ROM),
      3) hashes comprobados,
      4) que escribas a mano una frase de confirmacion exacta.

    Ante cualquier incompatibilidad la operacion se DETIENE y se invalida la validacion.

.NOTES
    Ejecutar con INICIAR_INSTALADOR.bat (o: powershell -ExecutionPolicy Bypass -File .\Instalador_Z4.ps1)
#>
[CmdletBinding()]
param()

Set-StrictMode -Version 2
$ErrorActionPreference = 'Stop'
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

# ---------------------------------------------------------------- configuracion
$Raiz = Split-Path -Parent $MyInvocation.MyCommand.Path
$Dir = [ordered]@{
    ROM   = Join-Path $Raiz '01_ROM_ANDROID12'
    TWRP  = Join-Path $Raiz '02_TWRP_RECOVERY'
    TOOLS = Join-Path $Raiz '03_ADB_FASTBOOT'
    DRV   = Join-Path $Raiz '04_DRIVERS_SONY'
    GAPPS = Join-Path $Raiz '05_GAPPS'
    BAK   = Join-Path $Raiz '06_BACKUP'
    DOC   = Join-Path $Raiz '07_DOCUMENTACION'
    VER   = Join-Path $Raiz '08_VERIFICACION'
}
$ArchivoHashesEsperados = Join-Path $Dir.VER 'hashes_esperados.csv'
$ArchivoHashesCalculados = Join-Path $Dir.VER 'hashes_calculados.csv'
$ArchivoInventario = Join-Path $Raiz 'inventario.csv'
$Registro = Join-Path $Dir.VER ('registro_{0:yyyyMMdd_HHmmss}.log' -f (Get-Date))

# Modelos admitidos. NO son intercambiables.
$Modelos = @{
    'SGP712' = @{ Codigo = 'karin_windy'; Nombre = 'Xperia Z4 Tablet Wi-Fi' }
    'SGP771' = @{ Codigo = 'karin';       Nombre = 'Xperia Z4 Tablet LTE'   }
}
$VendorIdSony = '0FCE'   # USB Vendor ID de Sony Mobile

# Descargas OFICIALES que el script puede hacer por ti (solo herramientas, nunca la ROM).
$DescargasOficiales = @(
    @{ Nombre = 'platform-tools-latest-windows.zip'; Carpeta = 'TOOLS'
       Url = 'https://dl.google.com/android/repository/platform-tools-latest-windows.zip'
       Desc = 'Android SDK Platform-Tools (ADB + Fastboot) de Google' }
    @{ Nombre = 'usb_driver_r13-windows.zip'; Carpeta = 'DRV'
       Url = 'https://dl.google.com/android/repository/usb_driver_r13-windows.zip'
       Desc = 'Google USB Driver (interfaz ADB/Fastboot)' }
)

# Estado de la sesion (se invalida ante cualquier error)
$Estado = @{
    Adb = $null; Fastboot = $null; ServidorAdb = $false
    ModeloAdb = $null; ModeloFastboot = $null; Modelo = $null
    Rom = $null; Twrp = $null; Gapps = $null
    ArchivosOK = $false; HashesOK = $false; HashesSinReferencia = @()
    BackupHecho = $false
}

class Detencion : System.Exception { Detencion([string]$m) : base($m) {} }

# ---------------------------------------------------------------- utilidades
function Escribir([string]$Texto, [string]$Nivel = 'INFO') {
    $colores = @{ INFO = 'Gray'; OK = 'Green'; AVISO = 'Yellow'; ERROR = 'Red'; PASO = 'Cyan' }
    $linea = '[{0:HH:mm:ss}] [{1}] {2}' -f (Get-Date), $Nivel, $Texto
    Write-Host $linea -ForegroundColor $colores[$Nivel]
    try { Add-Content -Path $Registro -Value $linea -Encoding UTF8 } catch { }
}

function Detener([string]$Motivo) {
    $Estado.ArchivosOK = $false
    $Estado.HashesOK = $false
    throw [Detencion]::new($Motivo)
}

function Pausa { [void](Read-Host "`nPulsa Enter para continuar") }

function Confirmar-Frase([string]$Descripcion, [string]$Frase) {
    Write-Host ''
    Write-Host '==================== CONFIRMACION REQUERIDA ====================' -ForegroundColor Yellow
    Write-Host $Descripcion -ForegroundColor Yellow
    Write-Host ''
    Write-Host "Para continuar escribe EXACTAMENTE:  $Frase" -ForegroundColor Yellow
    Write-Host 'Cualquier otra respuesta cancela la operacion.' -ForegroundColor Yellow
    $r = Read-Host '>'
    if ($r -cne $Frase) {
        Escribir 'Operacion cancelada por el usuario.' 'AVISO'
        return $false
    }
    Escribir "Confirmado por el usuario: $Frase" 'AVISO'
    return $true
}

function Preguntar-SiNo([string]$Pregunta) {
    $r = Read-Host "$Pregunta [s/N]"
    return ($r -match '^(s|si|sí)$')
}

# Ejecuta un programa nativo capturando stdout+stderr sin que PowerShell 5.1 lo trate como error.
function Ejecutar([string]$Exe, [string[]]$Argumentos, [int]$TimeoutSeg = 60) {
    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName = $Exe
    $psi.Arguments = ($Argumentos | ForEach-Object { if ($_ -match '\s') { '"' + $_ + '"' } else { $_ } }) -join ' '
    $psi.UseShellExecute = $false
    $psi.RedirectStandardOutput = $true
    $psi.RedirectStandardError = $true
    $psi.CreateNoWindow = $true
    $p = [System.Diagnostics.Process]::Start($psi)
    $tOut = $p.StandardOutput.ReadToEndAsync()
    $tErr = $p.StandardError.ReadToEndAsync()
    if (-not $p.WaitForExit($TimeoutSeg * 1000)) {
        try { $p.Kill() } catch { }
        return [pscustomobject]@{ Codigo = -1; Salida = 'TIEMPO AGOTADO'; Texto = 'TIEMPO AGOTADO' }
    }
    $p.WaitForExit()
    # Si un proceso hijo (p. ej. el servidor adb) hereda la tuberia, no esperar indefinidamente.
    [void][System.Threading.Tasks.Task]::WaitAll(@($tOut, $tErr), 5000)
    $o = if ($tOut.IsCompleted) { $tOut.Result } else { '' }
    $e = if ($tErr.IsCompleted) { $tErr.Result } else { '' }
    return [pscustomobject]@{ Codigo = $p.ExitCode; Salida = $o; Error = $e; Texto = ($o + "`n" + $e).Trim() }
}

# Igual que Ejecutar pero mostrando la salida en vivo (sideload, pull, flash).
function Ejecutar-Visible([string]$Exe, [string[]]$Argumentos) {
    Escribir ("Ejecutando: {0} {1}" -f (Split-Path $Exe -Leaf), ($Argumentos -join ' ')) 'PASO'
    $citados = $Argumentos | ForEach-Object { if ($_ -match '\s') { '"' + $_ + '"' } else { $_ } }
    $p = Start-Process -FilePath $Exe -ArgumentList $citados -NoNewWindow -Wait -PassThru
    return $p.ExitCode
}

function Buscar-Herramienta([string]$Nombre) {
    $local = Get-ChildItem -Path $Dir.TOOLS -Filter $Nombre -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($local) { return $local.FullName }
    $cmd = Get-Command $Nombre -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    return $null
}

function Requerir-Herramientas {
    if (-not $Estado.Adb)      { $Estado.Adb = Buscar-Herramienta 'adb.exe' }
    if (-not $Estado.Fastboot) { $Estado.Fastboot = Buscar-Herramienta 'fastboot.exe' }
    if (-not $Estado.Adb -or -not $Estado.Fastboot) {
        Detener 'No se encuentran adb.exe / fastboot.exe. Usa la opcion 2 para descargar Platform-Tools.'
    }
    if (-not $Estado.ServidorAdb) {
        # Arrancar el servidor sin redirigir la salida (el demonio queda en segundo plano).
        Start-Process -FilePath $Estado.Adb -ArgumentList 'start-server' -NoNewWindow -Wait
        $Estado.ServidorAdb = $true
    }
}

# ---------------------------------------------------------------- 1. descargas oficiales
function Descargar-Herramientas {
    Escribir 'Descarga de herramientas OFICIALES de Google (no se descarga ninguna ROM).' 'PASO'
    foreach ($d in $DescargasOficiales) {
        $destino = Join-Path $Dir[$d.Carpeta] $d.Nombre
        Write-Host ("`n{0}`n  URL: {1}`n  Destino: {2}" -f $d.Desc, $d.Url, $destino)
        if (Test-Path $destino) { Escribir 'Ya existe, se conserva.' 'OK'; continue }
        if (-not (Preguntar-SiNo '¿Descargar?')) { continue }
        [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
        $ProgressPreference = 'SilentlyContinue'
        Invoke-WebRequest -Uri $d.Url -OutFile $destino -UseBasicParsing
        $h = (Get-FileHash -Path $destino -Algorithm SHA256).Hash
        Escribir ("Descargado {0} ({1:N0} bytes) SHA256={2}" -f $d.Nombre, (Get-Item $destino).Length, $h) 'OK'
        Expand-Archive -Path $destino -DestinationPath $Dir[$d.Carpeta] -Force
        Escribir "Extraido en $($Dir[$d.Carpeta])" 'OK'
    }
    $Estado.Adb = $null; $Estado.Fastboot = $null; $Estado.ServidorAdb = $false
    Write-Host "`nLos drivers de Sony (Xperia Companion / driver Fastboot de Sony) se descargan a mano: ver 04_DRIVERS_SONY\LEEME.txt" -ForegroundColor Yellow
}

# ---------------------------------------------------------------- 2. deteccion USB y controladores
function Verificar-Controladores {
    Escribir 'Buscando dispositivos USB de Sony (VID_0FCE)...' 'PASO'
    $disp = @(Get-PnpDevice -PresentOnly -ErrorAction SilentlyContinue |
              Where-Object { $_.InstanceId -match "VID_$VendorIdSony" })
    if ($disp.Count -eq 0) {
        Escribir 'No hay ningun dispositivo Sony conectado por USB.' 'ERROR'
        Write-Host @'
  - Usa un cable USB de datos (no solo carga) y un puerto USB trasero del PC.
  - Modo normal: tableta encendida y desbloqueada.
  - Modo Fastboot: apagada, mantener VOLUMEN ARRIBA y conectar el cable (LED azul).
  - Modo Flash:    apagada, mantener VOLUMEN ABAJO  y conectar el cable (LED verde).
'@
        return $false
    }
    $todoOK = $true
    foreach ($d in $disp) {
        $pid_ = if ($d.InstanceId -match 'PID_([0-9A-F]{4})') { $Matches[1] } else { '????' }
        $modo = switch -Regex ($pid_) {
            '^0DDE$' { 'Fastboot (bootloader)' }
            '^ADDE$' { 'Modo Flash (S1)' }
            default  { 'Android / MTP / ADB' }
        }
        $nivel = if ($d.Status -eq 'OK') { 'OK' } else { 'ERROR' }
        if ($d.Status -ne 'OK') { $todoOK = $false }
        Escribir ("{0} | Clase={1} | Estado={2} | PID={3} | Modo probable: {4}" -f $d.FriendlyName, $d.Class, $d.Status, $pid_, $modo) $nivel
    }
    if (-not $todoOK) {
        Escribir 'Hay interfaces sin controlador o con error. Instala el Google USB Driver (04_DRIVERS_SONY) desde el Administrador de dispositivos.' 'ERROR'
        Write-Host '  Ver 07_DOCUMENTACION\GUIA_INSTALACION.md, seccion 3 "Instalacion de controladores".'
    }
    return $todoOK
}

# ---------------------------------------------------------------- 3. ADB e identificacion de modelo
function Estado-Adb {
    $r = Ejecutar $Estado.Adb @('devices')
    $lineas = @($r.Salida -split "`r?`n" | Where-Object { $_ -match "^\S+\s+(device|unauthorized|offline|recovery|sideload|bootloader)$" })
    return ,$lineas
}

function Getprop([string]$Prop) {
    return (Ejecutar $Estado.Adb @('shell', 'getprop', $Prop)).Salida.Trim()
}

function Identificar-ModeloAdb {
    Requerir-Herramientas
    Escribir 'Comprobando acceso ADB...' 'PASO'
    $lineas = Estado-Adb
    if ($lineas.Count -eq 0) { Detener 'ADB no ve ningun dispositivo. Activa Depuracion USB (guia, seccion 5).' }
    if ($lineas.Count -gt 1) { Detener 'Hay mas de un dispositivo ADB conectado. Deja solo la tableta.' }
    $modo = ($lineas[0] -split '\s+')[1]
    if ($modo -eq 'unauthorized') { Detener 'Dispositivo NO autorizado: acepta el aviso "¿Permitir depuracion USB?" en la tableta.' }
    if ($modo -eq 'offline')      { Detener 'Dispositivo offline: desconecta y vuelve a conectar el cable.' }
    if ($modo -eq 'sideload')     { Detener 'La tableta esta en modo sideload; en ese modo no se puede leer el modelo.' }

    $p = [ordered]@{
        'ro.product.model'          = Getprop 'ro.product.model'
        'ro.product.device'         = Getprop 'ro.product.device'
        'ro.product.name'           = Getprop 'ro.product.name'
        'ro.product.manufacturer'   = Getprop 'ro.product.manufacturer'
        'ro.build.version.release'  = Getprop 'ro.build.version.release'
        'ro.build.display.id'       = Getprop 'ro.build.display.id'
        'ro.product.cpu.abilist'    = Getprop 'ro.product.cpu.abilist'
        'ro.boot.hardware'          = Getprop 'ro.boot.hardware'
    }
    foreach ($k in $p.Keys) { Escribir ("{0,-26} = {1}" -f $k, $p[$k]) }

    $modelo = $null
    foreach ($m in $Modelos.Keys) { if ($p['ro.product.model'] -match $m) { $modelo = $m } }
    if (-not $modelo) {
        # En TWRP/LineageOS el modelo puede venir solo como nombre de dispositivo
        foreach ($m in $Modelos.Keys) { if ($p['ro.product.device'] -ceq $Modelos[$m].Codigo) { $modelo = $m } }
    }
    if (-not $modelo) { Detener ("Modelo no admitido: '{0}' / '{1}'. Este paquete es solo para SGP712 y SGP771." -f $p['ro.product.model'], $p['ro.product.device']) }

    $codigoEsperado = $Modelos[$modelo].Codigo
    if ($p['ro.product.device'] -and $p['ro.product.device'] -cne $codigoEsperado -and $p['ro.product.device'] -notmatch $modelo) {
        Escribir ("ro.product.device='{0}' (esperado '{1}' en LineageOS; en el firmware de Sony puede aparecer el numero de modelo)." -f $p['ro.product.device'], $codigoEsperado) 'AVISO'
    }
    if (-not $p['ro.product.cpu.abilist']) {
        Escribir 'No se pudo leer ro.product.cpu.abilist (normal en algunos recovery).' 'AVISO'
    } elseif ($p['ro.product.cpu.abilist'] -notmatch 'arm64-v8a') {
        Detener "La CPU no informa arm64-v8a ('$($p['ro.product.cpu.abilist'])'). Incompatible con BiTGApps ARM64."
    }
    Fijar-Modelo $modelo 'ADB'
    $Estado.ModeloAdb = $modelo
    if ($modo -eq 'recovery') { Escribir 'La tableta esta en modo recovery.' 'INFO' }
    return $modelo
}

function Fijar-Modelo([string]$Modelo, [string]$Origen) {
    if ($Estado.Modelo -and $Estado.Modelo -ne $Modelo) {
        $anterior = $Estado.Modelo
        $Estado.Modelo = $null
        Detener "INCOHERENCIA: antes se detecto $anterior y ahora $Origen informa $Modelo. ¿Hay otra tableta conectada?"
    }
    $Estado.Modelo = $Modelo
    Escribir ("Modelo identificado por {0}: {1} ({2}, codigo '{3}')" -f $Origen, $Modelo, $Modelos[$Modelo].Nombre, $Modelos[$Modelo].Codigo) 'OK'
}

# ---------------------------------------------------------------- 4. Fastboot
function Comprobar-Fastboot([switch]$Silencioso) {
    Requerir-Herramientas
    if (-not $Silencioso) { Escribir 'Comprobando acceso Fastboot (tableta en modo Fastboot, LED azul)...' 'PASO' }
    $r = Ejecutar $Estado.Fastboot @('devices') 20
    $lineas = @($r.Texto -split "`r?`n" | Where-Object { $_ -match '\S+\s+fastboot' })
    if ($lineas.Count -eq 0) { Detener 'Fastboot no ve ningun dispositivo. Apaga la tableta, mantén VOLUMEN ARRIBA y conecta el USB (LED azul). Revisa el driver.' }
    if ($lineas.Count -gt 1) { Detener 'Hay mas de un dispositivo en Fastboot. Deja solo la tableta.' }

    $info = @{}
    foreach ($v in @('product', 'secure', 'unlocked', 'version-bootloader')) {
        $t = (Ejecutar $Estado.Fastboot @('getvar', $v) 15).Texto
        if ($t -match ("(?m)^\s*{0}:\s*(.+)$" -f [regex]::Escape($v))) { $info[$v] = $Matches[1].Trim() } else { $info[$v] = '' }
        if (-not $Silencioso) { Escribir ("fastboot getvar {0,-20} -> {1}" -f $v, $info[$v]) }
    }
    $modelo = $null
    foreach ($m in $Modelos.Keys) {
        if ($info['product'] -match $m -or $info['product'] -ceq $Modelos[$m].Codigo) { $modelo = $m }
    }
    if (-not $modelo) {
        Escribir "Fastboot no devuelve un modelo reconocible (product='$($info['product'])')." 'AVISO'
        if (-not $Estado.ModeloAdb) {
            Detener 'No se puede validar el modelo: identificalo primero por ADB (opcion 4) con la tableta encendida en el MISMO ciclo de conexion.'
        }
        Write-Host "El modelo identificado previamente por ADB es $($Estado.ModeloAdb)."
        if (-not (Confirmar-Frase "Confirma que la tableta en Fastboot es la MISMA que se identifico por ADB ($($Estado.ModeloAdb)). Comprueba la etiqueta de la bandeja SIM/microSD." "ES $($Estado.ModeloAdb)")) {
            Detener 'Modelo en Fastboot no confirmado.'
        }
        $modelo = $Estado.ModeloAdb
    }
    Fijar-Modelo $modelo 'Fastboot'
    $Estado.ModeloFastboot = $modelo
    $desbloqueado = ($info['unlocked'] -match 'yes|true') -or ($info['secure'] -match 'no|false')
    return [pscustomobject]@{ Modelo = $modelo; Info = $info; Desbloqueado = $desbloqueado }
}

# ---------------------------------------------------------------- 5. archivos
function Leer-EntradaZip([string]$Zip, [string]$Entrada) {
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $z = [System.IO.Compression.ZipFile]::OpenRead($Zip)
    try {
        $e = $z.Entries | Where-Object { $_.FullName -eq $Entrada } | Select-Object -First 1
        if (-not $e) { return $null }
        $sr = New-Object System.IO.StreamReader($e.Open())
        try { return $sr.ReadToEnd() } finally { $sr.Dispose() }
    } finally { $z.Dispose() }
}

function Existe-EntradaZip([string]$Zip, [string]$Entrada) {
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $z = [System.IO.Compression.ZipFile]::OpenRead($Zip)
    try { return [bool]($z.Entries | Where-Object { $_.FullName -eq $Entrada } | Select-Object -First 1) } finally { $z.Dispose() }
}

function Probar-Zip([string]$Zip) {
    # Lee todas las entradas completas para detectar archivos truncados o corruptos.
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $z = [System.IO.Compression.ZipFile]::OpenRead($Zip)
    try {
        $buf = New-Object byte[] 1048576
        foreach ($e in $z.Entries) {
            $s = $e.Open()
            try { while ($s.Read($buf, 0, $buf.Length) -gt 0) { } } finally { $s.Dispose() }
        }
        return $z.Entries.Count
    } finally { $z.Dispose() }
}

function Es-ImagenAndroid([string]$Img) {
    $fs = [System.IO.File]::OpenRead($Img)
    try {
        $b = New-Object byte[] 8
        [void]$fs.Read($b, 0, 8)
        return ([System.Text.Encoding]::ASCII.GetString($b) -eq 'ANDROID!')
    } finally { $fs.Dispose() }
}

function Unico([string]$Carpeta, [string]$Filtro, [string]$Que) {
    $f = @(Get-ChildItem -Path $Carpeta -Filter $Filtro -File -ErrorAction SilentlyContinue)
    if ($f.Count -eq 0) { Detener "Falta $Que en $Carpeta (patron $Filtro). Ver LEEME.txt de esa carpeta." }
    if ($f.Count -gt 1) { Detener "Hay varios archivos de $Que en $Carpeta. Deja solo el correcto: $($f.Name -join ', ')" }
    return $f[0]
}

function Verificar-Archivos {
    $Estado.ArchivosOK = $false
    if (-not $Estado.Modelo) { Detener 'Primero identifica el modelo (opcion 4 o 5). Los archivos se validan contra un modelo concreto.' }
    $m = $Estado.Modelo; $cod = $Modelos[$m].Codigo
    $otro = @($Modelos.Keys | Where-Object { $_ -ne $m })[0]; $codOtro = $Modelos[$otro].Codigo
    Escribir "Verificando archivos para $m ($cod)..." 'PASO'

    # --- ROM
    $rom = Unico $Dir.ROM '*.zip' 'la ROM LineageOS 19.1'
    Escribir "ROM: $($rom.Name) ($('{0:N0}' -f $rom.Length) bytes)"
    if ($rom.Name -notmatch 'lineage-19\.1') { Detener "El nombre de la ROM no indica LineageOS 19.1: $($rom.Name)" }
    $nombreCod = if ($rom.Name -match 'karin_windy') { 'karin_windy' } elseif ($rom.Name -match 'karin') { 'karin' } else { '' }
    if (-not $nombreCod) { Detener "El nombre de la ROM no contiene el codigo de dispositivo (karin / karin_windy)." }
    if ($nombreCod -cne $cod) { Detener "INCOMPATIBLE: la ROM es para '$nombreCod' y la tableta es $m ('$cod')." }
    Escribir 'Comprobando integridad del ZIP (lectura completa)...'
    try { $n = Probar-Zip $rom.FullName } catch { Detener "La ROM esta danada o incompleta: $($_.Exception.Message)" }
    Escribir "ZIP legible: $n entradas." 'OK'
    $us = Leer-EntradaZip $rom.FullName 'META-INF/com/google/android/updater-script'
    if (-not $us) { Detener 'La ROM no contiene META-INF/com/google/android/updater-script: no es un paquete flasheable reconocible.' }
    $asserts = @([regex]::Matches($us, 'getprop\("ro\.(?:product\.device|build\.product)"\)\s*==\s*"([^"]+)"') | ForEach-Object { $_.Groups[1].Value } | Sort-Object -Unique)
    Escribir ("Dispositivos aceptados por el updater-script: {0}" -f ($asserts -join ', '))
    if ($asserts.Count -eq 0) { Detener 'El updater-script no declara el dispositivo. No se puede garantizar la compatibilidad.' }
    if ($asserts -cnotcontains $cod) { Detener "INCOMPATIBLE: el updater-script de la ROM no acepta '$cod'." }
    if ($asserts -ccontains $codOtro) { Escribir "El updater-script acepta tambien '$codOtro'. Revisa el hilo del desarrollador antes de seguir." 'AVISO' }
    if (-not (Existe-EntradaZip $rom.FullName 'boot.img')) { Escribir 'La ROM no contiene boot.img en la raiz (el paso de flasheo de boot no estara disponible).' 'AVISO' }
    $Estado.Rom = $rom.FullName

    # --- TWRP
    $twrp = Unico $Dir.TWRP '*.img' 'la imagen TWRP'
    Escribir "TWRP: $($twrp.Name) ($('{0:N0}' -f $twrp.Length) bytes)"
    if (-not (Es-ImagenAndroid $twrp.FullName)) { Detener 'La imagen TWRP no tiene cabecera ANDROID!: no es una imagen de arranque valida o esta danada.' }
    if ($twrp.Length -lt 8MB -or $twrp.Length -gt 64MB) { Detener "Tamano de TWRP anomalo ($($twrp.Length) bytes)." }
    $twrpCod = if ($twrp.Name -match 'karin_windy') { 'karin_windy' } elseif ($twrp.Name -match 'karin') { 'karin' } else { '' }
    if ($twrpCod -and $twrpCod -cne $cod) { Detener "INCOMPATIBLE: la imagen TWRP es para '$twrpCod' y la tableta es '$cod'." }
    if (-not $twrpCod) {
        Escribir 'El nombre de TWRP no indica karin ni karin_windy.' 'AVISO'
        if (-not (Confirmar-Frase "Confirma que el hilo de TWRP 3.7.0 del desarrollador indica que ESTA imagen sirve para $m." "TWRP VALE PARA $m")) {
            Detener 'Compatibilidad de TWRP no confirmada.'
        }
    }
    $Estado.Twrp = $twrp.FullName

    # --- GApps (opcional)
    $g = @(Get-ChildItem -Path $Dir.GAPPS -Filter '*.zip' -File -ErrorAction SilentlyContinue)
    $Estado.Gapps = $null
    if ($g.Count -gt 1) { Detener "Hay varios paquetes GApps en 05_GAPPS. Deja solo uno." }
    if ($g.Count -eq 1) {
        Escribir "GApps: $($g[0].Name)"
        if ($g[0].Name -notmatch 'arm64')   { Detener 'El paquete GApps no es ARM64.' }
        if ($g[0].Name -match '12\.1') { Detener 'El paquete GApps es para Android 12.1. El desarrollador de la ROM indica GApps para Android 12 (NO 12.1).' }
        if ($g[0].Name -notmatch '(^|[-_])12([-_]|\.0)') { Detener 'El paquete GApps no indica Android 12.' }
        try { [void](Probar-Zip $g[0].FullName) } catch { Detener "El paquete GApps esta danado: $($_.Exception.Message)" }
        $Estado.Gapps = $g[0].FullName
        Escribir 'GApps validado por nombre e integridad.' 'OK'
    } else {
        Escribir 'Sin GApps (opcional).' 'INFO'
    }
    $Estado.ArchivosOK = $true
    Escribir "Archivos coherentes con $m." 'OK'
}

# ---------------------------------------------------------------- 6. hashes e inventario
function Leer-HashesEsperados {
    $t = @{}
    if (Test-Path $ArchivoHashesEsperados) {
        foreach ($f in (Import-Csv -Path $ArchivoHashesEsperados -Delimiter ';')) {
            if ($f.Archivo -and $f.SHA256 -match '^[0-9A-Fa-f]{64}$') { $t[$f.Archivo] = $f }
        }
    }
    return $t
}

function Validar-Hashes {
    $Estado.HashesOK = $false
    $Estado.HashesSinReferencia = @()
    Escribir 'Calculando SHA256 de todos los archivos del paquete...' 'PASO'
    $esperados = Leer-HashesEsperados
    $carpetas = @('ROM', 'TWRP', 'TOOLS', 'DRV', 'GAPPS')
    $filas = @(); $fallo = $false
    foreach ($c in $carpetas) {
        foreach ($f in (Get-ChildItem -Path $Dir[$c] -File -ErrorAction SilentlyContinue | Where-Object { $_.Extension -in '.zip', '.img', '.exe', '.msi' })) {
            $h = (Get-FileHash -Path $f.FullName -Algorithm SHA256).Hash.ToUpper()
            $ref = $esperados[$f.Name]
            if ($ref) {
                if ($ref.SHA256.ToUpper() -eq $h) { $est = 'VERIFICADO (coincide con hash publicado)'; $nivel = 'OK' }
                else { $est = 'ERROR: NO COINCIDE'; $nivel = 'ERROR'; $fallo = $true }
            } else {
                $est = 'SIN HASH DE REFERENCIA'; $nivel = 'AVISO'
                $Estado.HashesSinReferencia += $f.Name
            }
            Escribir ("{0,-55} {1}  {2}" -f $f.Name, $h, $est) $nivel
            $filas += [pscustomobject]@{
                Carpeta = Split-Path $Dir[$c] -Leaf; Archivo = $f.Name; Bytes = $f.Length
                SHA256 = $h; Esperado = if ($ref) { $ref.SHA256.ToUpper() } else { '' }
                Fuente = if ($ref) { $ref.URL } else { '' }; Estado = $est
                Fecha = (Get-Date).ToString('s')
            }
        }
    }
    $filas | Export-Csv -Path $ArchivoHashesCalculados -Delimiter ';' -NoTypeInformation -Encoding UTF8
    Actualizar-Inventario $filas
    if ($fallo) { Detener 'Al menos un archivo NO coincide con su hash publicado. Borralo y descargalo de nuevo desde la fuente original.' }
    $Estado.HashesOK = $true
    Escribir "Hashes guardados en $ArchivoHashesCalculados" 'OK'
}

function Actualizar-Inventario($Filas) {
    $inv = @()
    if (Test-Path $ArchivoInventario) { $inv = @(Import-Csv -Path $ArchivoInventario -Delimiter ';') }
    foreach ($f in $Filas) {
        $version = if ($f.Archivo -match '(lineage-[\d.]+-\d{8})') { $Matches[1] }
                   elseif ($f.Archivo -match '(\d+\.\d+(\.\d+)?)') { $Matches[1] } else { '' }
        $modelo = if ($f.Archivo -match 'karin_windy') { 'SGP712 (karin_windy)' }
                  elseif ($f.Archivo -match 'karin') { 'SGP771 (karin)' }
                  elseif ($f.Carpeta -match 'GAPPS|ADB|DRIVERS') { 'Independiente del modelo' } else { 'Por confirmar' }
        $fila = $inv | Where-Object { $_.Nombre -eq $f.Archivo } | Select-Object -First 1
        if (-not $fila) {
            $fila = [pscustomobject]@{ Nombre = $f.Archivo; Version = $version; Tamano_bytes = ''; Modelo_compatible = $modelo
                                       URL_original = $f.Fuente; SHA256 = ''; Estado_verificacion = ''; Carpeta = $f.Carpeta }
            $inv += $fila
        }
        $fila.Tamano_bytes = $f.Bytes
        $fila.SHA256 = $f.SHA256
        $fila.Estado_verificacion = $f.Estado
        if ($f.Fuente) { $fila.URL_original = $f.Fuente }
    }
    # Quitar filas de marcador (PENDIENTE...) de las carpetas que ya tienen archivos reales
    $carpetasConArchivo = @($Filas | ForEach-Object { $_.Carpeta } | Sort-Object -Unique)
    $inv = @($inv | Where-Object { -not ($_.Nombre -like 'PENDIENTE*' -and $carpetasConArchivo -contains $_.Carpeta) })
    $inv | Export-Csv -Path $ArchivoInventario -Delimiter ';' -NoTypeInformation -Encoding UTF8
    Escribir "inventario.csv actualizado." 'OK'
}

# ---------------------------------------------------------------- 7. copia de seguridad
function Copia-Seguridad {
    Requerir-Herramientas
    $modelo = Identificar-ModeloAdb
    $destino = Join-Path $Dir.BAK ('{0}_{1:yyyyMMdd_HHmmss}' -f $modelo, (Get-Date))
    New-Item -ItemType Directory -Path $destino -Force | Out-Null
    Escribir "Copia de seguridad en $destino" 'PASO'

    (Ejecutar $Estado.Adb @('shell', 'getprop') 60).Salida | Set-Content -Path (Join-Path $destino 'getprop.txt') -Encoding UTF8
    (Ejecutar $Estado.Adb @('shell', 'pm', 'list', 'packages', '-3') 60).Salida | Set-Content -Path (Join-Path $destino 'apps_instaladas_por_usuario.txt') -Encoding UTF8
    (Ejecutar $Estado.Adb @('shell', 'df', '-h') 60).Salida | Set-Content -Path (Join-Path $destino 'particiones_df.txt') -Encoding UTF8
    Escribir 'Guardados: propiedades, lista de apps, ocupacion de particiones.' 'OK'

    $libre = (Get-PSDrive -Name ((Split-Path $destino -Qualifier).TrimEnd(':'))).Free
    Escribir ("Espacio libre en el disco del PC: {0:N1} GB" -f ($libre / 1GB))

    $carpetas = @('DCIM', 'Pictures', 'Movies', 'Music', 'Download', 'Documents', 'Podcasts', 'Ringtones', 'Notifications', 'Alarms', 'WhatsApp', 'Telegram')
    foreach ($c in $carpetas) {
        $existe = (Ejecutar $Estado.Adb @('shell', "if [ -d /sdcard/$c ]; then echo SI; fi")).Salida.Trim()
        if ($existe -ne 'SI') { continue }
        $tam = (Ejecutar $Estado.Adb @('shell', "du -sh /sdcard/$c 2>/dev/null")).Salida.Trim()
        if (Preguntar-SiNo "Copiar /sdcard/$c ($tam)?") {
            $rc = Ejecutar-Visible $Estado.Adb @('pull', '-a', "/sdcard/$c", (Join-Path $destino 'sdcard'))
            if ($rc -ne 0) { Escribir "adb pull de $c termino con codigo $rc" 'AVISO' }
        }
    }
    Write-Host @'

OPCIONAL: "adb backup" (obsoleto, pero funciona en el Android de fabrica de la Z4) guarda datos de apps
que permiten copia. La tableta pedira confirmacion en pantalla; puedes dejar la contrasena vacia.
'@
    if (Preguntar-SiNo 'Ejecutar adb backup -apk -all (sin -shared, ya copiado arriba)?') {
        [void](Ejecutar-Visible $Estado.Adb @('backup', '-apk', '-all', '-f', (Join-Path $destino 'apps.ab')))
    }
    Write-Host @'

NO SE PUEDEN COPIAR desde aqui: datos privados de apps sin permiso de copia, cuentas, la particion TA
(claves DRM). La particion TA solo se puede respaldar con root ANTES de desbloquear; ver guia, seccion 7.
Revisa tambien que tus fotos esten sincronizadas en la nube y anota tus cuentas y contrasenas.
'@
    $Estado.BackupHecho = $true
    Escribir 'Copia de seguridad terminada.' 'OK'
}

# ---------------------------------------------------------------- 8. bootloader
function Instrucciones-Bootloader {
    $txt = @'
=========================== DESBLOQUEO DEL BOOTLOADER ===========================
ADVERTENCIAS (leer antes de nada)
 * BORRA TODOS LOS DATOS de la tableta (restablecimiento de fabrica).
 * Se pierden de forma IRREVERSIBLE las claves DRM de la particion TA (Widevine L1,
   algunas funciones de camara/imagen de Sony) salvo que hayas respaldado la TA antes.
 * Sony advierte que no hay forma oficial de volver atras y que se pierde la garantia.
 * Desactiva "My Xperia / Proteccion de Xperia" antes de desbloquear.

1. Comprobar si esta permitido: en la tableta marca *#*#7378423#*#* en la app de
   telefono/calculadora o en el marcador -> Service info -> Configuration ->
   Rooting status. Debe decir "Bootloader unlock allowed: Yes".
   Si dice "No", el desbloqueo es IMPOSIBLE en esta unidad: DETENTE aqui.
2. Obtener el IMEI (SGP771) o el numero del dispositivo (SGP712, Wi-Fi):
   Ajustes > Informacion del tablet > Estado.
3. Solicitar el codigo en la web oficial de Sony Open Devices:
   https://opendevices.sony.net/aosp-on-xperia-open-devices/get-started/unlock-bootloader/
   (seleccionar el modelo, aceptar condiciones, introducir IMEI/ID, recibir el codigo por correo).
4. Activar "Desbloqueo OEM" en Opciones de desarrollador (si aparece).
5. Apagar la tableta, mantener VOLUMEN ARRIBA y conectar el USB (LED azul = Fastboot).
6. Comando (lo ejecuta este programa solo con confirmacion, opcion 9):
       fastboot oem unlock 0x<CODIGO_DE_SONY>
================================================================================
'@
    Write-Host $txt
    Escribir 'Instrucciones de desbloqueo mostradas.' 'INFO'
}

function Desbloquear-Bootloader {
    Instrucciones-Bootloader
    if (-not $Estado.BackupHecho) {
        Escribir 'No se ha hecho la copia de seguridad en esta sesion (opcion 8).' 'AVISO'
        if (-not (Confirmar-Frase 'Vas a continuar SIN copia de seguridad hecha con este programa.' 'SIN COPIA')) { return }
    }
    $fb = Comprobar-Fastboot
    if ($fb.Desbloqueado) { Escribir 'Fastboot indica que el bootloader YA esta desbloqueado. No hace falta repetir.' 'OK'; return }
    $codigo = (Read-Host 'Introduce el codigo de desbloqueo de Sony (16 caracteres hexadecimales, sin 0x)').Trim()
    if ($codigo -match '^0x') { $codigo = $codigo.Substring(2) }
    if ($codigo -notmatch '^[0-9A-Fa-f]{16}$') { Detener 'El codigo no tiene el formato esperado (16 hexadecimales).' }
    if (-not (Confirmar-Frase "Se ejecutara: fastboot oem unlock 0x$codigo`nEsto BORRA LA TABLETA y elimina las claves DRM. Modelo: $($fb.Modelo)." "DESBLOQUEAR $($fb.Modelo)")) { return }
    [void](Comprobar-Fastboot -Silencioso)   # revalidar justo antes
    $rc = Ejecutar-Visible $Estado.Fastboot @('oem', 'unlock', "0x$codigo")
    if ($rc -ne 0) { Detener "fastboot oem unlock devolvio $rc. No continues; revisa el codigo y el estado de 'Rooting status'." }
    Escribir 'Desbloqueo enviado. Comprueba con la opcion 5 que ahora figura como desbloqueado.' 'OK'
}

# ---------------------------------------------------------------- 9. instalacion guiada
function Comprobar-Requisitos-Flasheo {
    if (-not $Estado.Modelo)     { Detener 'Modelo no identificado.' }
    if (-not $Estado.ArchivosOK) { Detener 'Archivos no validados (opcion 6).' }
    if (-not $Estado.HashesOK)   { Detener 'Hashes no validados (opcion 7).' }
    $criticos = @($Estado.HashesSinReferencia | Where-Object { $_ -in @((Split-Path $Estado.Rom -Leaf), (Split-Path $Estado.Twrp -Leaf)) })
    if ($criticos.Count -gt 0) {
        Escribir ("Sin hash publicado para: {0}" -f ($criticos -join ', ')) 'AVISO'
        Write-Host 'Si el desarrollador publica SHA256/MD5, anotalo en 08_VERIFICACION\hashes_esperados.csv y repite la opcion 7.'
        if (-not (Confirmar-Frase 'Vas a usar archivos sin hash de referencia (solo se ha comprobado nombre, cabecera e integridad del ZIP).' 'ACEPTO SIN HASH')) {
            Detener 'Instalacion cancelada: faltan hashes de referencia.'
        }
    }
}

function Extraer-Boot {
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $destino = Join-Path $Dir.VER ('boot_de_{0}.img' -f [IO.Path]::GetFileNameWithoutExtension($Estado.Rom))
    $z = [System.IO.Compression.ZipFile]::OpenRead($Estado.Rom)
    try {
        $e = $z.Entries | Where-Object { $_.FullName -eq 'boot.img' } | Select-Object -First 1
        if (-not $e) { Detener 'La ROM no contiene boot.img.' }
        [System.IO.Compression.ZipFileExtensions]::ExtractToFile($e, $destino, $true)
    } finally { $z.Dispose() }
    if (-not (Es-ImagenAndroid $destino)) { Detener 'boot.img extraido no es una imagen Android valida.' }
    Escribir ("boot.img extraido: {0} SHA256={1}" -f $destino, (Get-FileHash $destino -Algorithm SHA256).Hash) 'OK'
    return $destino
}

function Instalacion-Guiada {
    Requerir-Herramientas
    Comprobar-Requisitos-Flasheo
    $m = $Estado.Modelo
    Write-Host @"

======================= INSTALACION GUIADA ($m) =======================
Orden (contrastalo con el primer mensaje del hilo de XDA; si difiere, manda el hilo):
  A. Tableta en Fastboot, bootloader desbloqueado.
  B. Flashear boot.img de la ROM (necesario para que arranque este TWRP).
  C. Flashear TWRP en la particion recovery.
  D. Arrancar TWRP: desconectar, apagar, VOLUMEN ABAJO + ENCENDIDO.
  E. En TWRP: Wipe > Format Data (escribir 'yes') y Wipe > Advanced Wipe
     (Dalvik/ART Cache, System, Data, Cache). LO HACES TU en la pantalla.
  F. En TWRP: Advanced > ADB Sideload > deslizar. Este programa envia la ROM.
  G. (Opcional) Repetir ADB Sideload para BiTGApps ANTES del primer arranque.
  H. Reboot System. El primer arranque puede tardar 5-15 minutos.
=======================================================================
"@
    # --- A + B
    Pausa
    $fb = Comprobar-Fastboot
    if (-not $fb.Desbloqueado) {
        Escribir 'Fastboot no confirma que el bootloader este desbloqueado (getvar unlocked/secure).' 'AVISO'
        if (-not (Confirmar-Frase 'Confirma que el bootloader esta desbloqueado (la tableta muestra aviso de desbloqueo al arrancar).' 'ESTA DESBLOQUEADO')) {
            Detener 'Bootloader no desbloqueado: no se puede flashear.'
        }
    }
    $boot = Extraer-Boot
    if (Confirmar-Frase "PASO B: se ejecutara  fastboot flash boot `"$(Split-Path $boot -Leaf)`"  en $m." "FLASHEAR BOOT $m") {
        [void](Comprobar-Fastboot -Silencioso)
        $rc = Ejecutar-Visible $Estado.Fastboot @('flash', 'boot', $boot)
        if ($rc -ne 0) { Detener "fastboot flash boot devolvio $rc." }
        Escribir 'boot flasheado.' 'OK'
    } else { Detener 'Paso B cancelado.' }

    # --- C
    if (Confirmar-Frase "PASO C: se ejecutara  fastboot flash recovery `"$(Split-Path $Estado.Twrp -Leaf)`"  en $m." "FLASHEAR TWRP $m") {
        [void](Comprobar-Fastboot -Silencioso)
        $rc = Ejecutar-Visible $Estado.Fastboot @('flash', 'recovery', $Estado.Twrp)
        if ($rc -ne 0) { Detener "fastboot flash recovery devolvio $rc." }
        Escribir 'TWRP flasheado.' 'OK'
    } else { Detener 'Paso C cancelado.' }

    # --- D + E
    Write-Host @'

PASO D: desconecta el cable. Mantén ENCENDIDO hasta que se apague (o VOL ARRIBA + ENCENDIDO
para forzar el apagado). Luego mantén VOLUMEN ABAJO + ENCENDIDO hasta ver TWRP.
Vuelve a conectar el cable con TWRP abierto.

PASO E (en la pantalla de TWRP, lo haces tu):
  Wipe > Format Data > escribir yes      (borra TODO, incluido el almacenamiento interno)
  Wipe > Advanced Wipe > marcar Dalvik/ART Cache, System, Data, Cache > deslizar
'@
    Pausa
    $modeloRec = Identificar-ModeloAdb    # en TWRP, adb shell funciona y debe dar el mismo modelo
    if ($modeloRec -ne $m) { Detener "TWRP informa $modeloRec, distinto de $m." }

    # --- F
    Write-Host "`nPASO F: en TWRP ve a Advanced > ADB Sideload y desliza. Despues pulsa Enter aqui."
    Pausa
    $l = Estado-Adb
    if (-not ($l -match 'sideload')) { Detener 'La tableta no esta en modo sideload.' }
    if (Confirmar-Frase "Se enviara la ROM: $(Split-Path $Estado.Rom -Leaf)" "INSTALAR ROM $m") {
        $rc = Ejecutar-Visible $Estado.Adb @('sideload', $Estado.Rom)
        # adb sideload a veces devuelve 1 con "Total xfer: 1.00x" aun habiendo ido bien
        Escribir "adb sideload termino con codigo $rc. Comprueba en TWRP que no haya 'Error' en rojo." 'AVISO'
        if (-not (Preguntar-SiNo '¿TWRP muestra la instalacion terminada sin errores?')) { Detener 'La instalacion de la ROM no se completo. No reinicies; revisa el registro de TWRP.' }
    } else { Detener 'Paso F cancelado.' }

    # --- G
    if ($Estado.Gapps) {
        Write-Host "`nPASO G: en TWRP vuelve a Advanced > ADB Sideload y desliza. Despues pulsa Enter."
        Pausa
        if (Confirmar-Frase "Se enviara GApps: $(Split-Path $Estado.Gapps -Leaf)" "INSTALAR GAPPS $m") {
            $rc = Ejecutar-Visible $Estado.Adb @('sideload', $Estado.Gapps)
            Escribir "adb sideload (GApps) termino con codigo $rc." 'AVISO'
        }
    }
    Write-Host @'

PASO H: en TWRP pulsa Reboot > System. Si TWRP ofrece instalar "TWRP app", responde Do not install.
El primer arranque tarda. Si en 20 minutos no arranca, vuelve a TWRP y revisa el hilo (bootloop).
'@
    Escribir 'Instalacion guiada terminada.' 'OK'
}

# ---------------------------------------------------------------- menu
function Resumen {
    $s = @(
        ('Modelo:          {0}' -f $(if ($Estado.Modelo) { "$($Estado.Modelo) ($($Modelos[$Estado.Modelo].Codigo))" } else { '-' }))
        ('ADB / Fastboot:  {0} / {1}' -f $(if ($Estado.ModeloAdb) { 'OK' } else { '-' }), $(if ($Estado.ModeloFastboot) { 'OK' } else { '-' }))
        ('Archivos:        {0}' -f $(if ($Estado.ArchivosOK) { 'VALIDADOS' } else { 'pendiente' }))
        ('Hashes:          {0}' -f $(if ($Estado.HashesOK) { 'VALIDADOS' } else { 'pendiente' }))
        ('Copia seguridad: {0}' -f $(if ($Estado.BackupHecho) { 'hecha' } else { 'pendiente' }))
    )
    Write-Host ($s -join "`n") -ForegroundColor DarkCyan
}

function Menu {
    while ($true) {
        Write-Host "`n==================== XPERIA Z4 TABLET -> LINEAGEOS 19.1 ====================" -ForegroundColor Cyan
        Resumen
        Write-Host @'
 --- Diagnostico (no modifica la tableta) ---
  1. Detectar tableta y verificar controladores USB
  2. Descargar ADB/Fastboot y Google USB Driver (oficiales)
  3. Comprobar herramientas ADB/Fastboot
  4. Comprobar ADB e identificar modelo (tableta encendida)
  5. Comprobar Fastboot (tableta en modo Fastboot)
  6. Verificar archivos (ROM, TWRP, GApps) contra el modelo
  7. Calcular y validar hashes SHA256 + actualizar inventario.csv
  8. Copia de seguridad de los datos accesibles (ADB)
 --- Operaciones irreversibles (exigen confirmacion escrita) ---
  9. Instrucciones y desbloqueo del bootloader
 10. Instalacion guiada: boot + TWRP + LineageOS + GApps
  0. Salir
'@
        $op = Read-Host 'Opcion'
        try {
            switch ($op) {
                '1'  { [void](Verificar-Controladores) }
                '2'  { Descargar-Herramientas }
                '3'  { Requerir-Herramientas; Escribir "adb: $($Estado.Adb)" 'OK'; Escribir "fastboot: $($Estado.Fastboot)" 'OK'
                       Escribir ((Ejecutar $Estado.Adb @('version')).Texto -split "`n")[0]
                       Escribir ((Ejecutar $Estado.Fastboot @('--version')).Texto -split "`n")[0] }
                '4'  { [void](Identificar-ModeloAdb) }
                '5'  { $r = Comprobar-Fastboot; Escribir ("Bootloader desbloqueado: {0}" -f $(if ($r.Desbloqueado) { 'SI' } else { 'NO / desconocido' })) }
                '6'  { Verificar-Archivos }
                '7'  { Validar-Hashes }
                '8'  { Copia-Seguridad }
                '9'  { Desbloquear-Bootloader }
                '10' { Instalacion-Guiada }
                '0'  { return }
                default { Write-Host 'Opcion no valida.' }
            }
        } catch [Detencion] {
            Escribir ('DETENIDO: ' + $_.Exception.Message) 'ERROR'
            Write-Host 'La validacion se ha invalidado. Corrige el problema y repite los pasos 4/5, 6 y 7.' -ForegroundColor Red
        } catch {
            Escribir ('ERROR INESPERADO: ' + $_.Exception.Message) 'ERROR'
            $Estado.ArchivosOK = $false; $Estado.HashesOK = $false
        }
    }
}

Escribir "Inicio. Carpeta del paquete: $Raiz"
Escribir "Registro: $Registro"
Menu
