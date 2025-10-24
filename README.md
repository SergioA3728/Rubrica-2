# Azure Web App - Integración con MySQL Database

## 📋 Descripción del Proyecto

Aplicación PHP de prueba para validar la conexión entre una Web App en Azure (desplegada en subred DMZ) y una base de datos MySQL en Azure, siguiendo las mejores prácticas de segmentación de red.

## 🏗️ Arquitectura

```
┌─────────────────────────────────────────────────────────────┐
│                      Internet                                │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       │ HTTPS
                       ▼
┌─────────────────────────────────────────────────────────────┐
│                   Azure Web App                              │
│              (App Service Plan - Linux)                      │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       │ VNet Integration
                       ▼
┌─────────────────────────────────────────────────────────────┐
│                    VNet DMZ                                  │
│                  Subred DMZ                                  │
│                                                              │
│  NSG Rules:                                                  │
│  ✅ Allow outbound to PRD:3306 (MySQL)                      │
│  ✅ Allow outbound to PRD:5432 (PostgreSQL)                 │
│  ❌ Deny to CTG subnet                                       │
│  ❌ Deny to LAN subnet                                       │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       │ Port 3306 (MySQL)
                       ▼
┌─────────────────────────────────────────────────────────────┐
│                    VNet PRD                                  │
│                  Subred PRD                                  │
│                                                              │
│  ┌───────────────────────────────────────────┐              │
│  │  Azure Database for MySQL                 │              │
│  │  mysql-forrubrica1.mysql.database.azure...│              │
│  │  Port: 3306                                │              │
│  │  SSL: Required                             │              │
│  └───────────────────────────────────────────┘              │
└─────────────────────────────────────────────────────────────┘
```

## 🚀 Guía de Implementación

### 1. Crear App Service Plan (Linux)

```bash
# Variables
$resourceGroup = "RG-Rubrica2"
$location = "eastus"  # Misma región que las VNets
$appServicePlan = "ASP-Rubrica2-Linux"
$webAppName = "webapp-rubrica2-dmz"

# Crear App Service Plan
az appservice plan create `
  --name $appServicePlan `
  --resource-group $resourceGroup `
  --location $location `
  --is-linux `
  --sku B1

# Crear Web App con PHP 8.2
az webapp create `
  --name $webAppName `
  --resource-group $resourceGroup `
  --plan $appServicePlan `
  --runtime "PHP:8.2"
```

### 2. Subir la Aplicación

**Opción A: Deployment desde Git**
```bash
# Configurar deployment desde repositorio local
cd c:\Users\cmast\OneDrive\Escritorio\U\6to\mineria de datos\rubrica\Rubrica-2

# Inicializar Git si no existe
git init
git add .
git commit -m "Initial commit - Azure Web App"

# Configurar deployment
az webapp deployment source config-local-git `
  --name $webAppName `
  --resource-group $resourceGroup

# Obtener credenciales y push
$gitUrl = az webapp deployment list-publishing-credentials `
  --name $webAppName `
  --resource-group $resourceGroup `
  --query scmUri -o tsv

git remote add azure $gitUrl
git push azure main
```

**Opción B: Deployment vía FTP/ZIP**
```bash
# Comprimir archivos
Compress-Archive -Path .\* -DestinationPath webapp.zip

# Desplegar
az webapp deployment source config-zip `
  --name $webAppName `
  --resource-group $resourceGroup `
  --src webapp.zip
```

### 3. Configurar Integración con VNet

```bash
# Variables de red
$vnetName = "VNet-DMZ"
$subnetName = "Subnet-DMZ"
$vnetResourceGroup = "RG-Network"  # Ajustar según tu configuración

# Obtener el ID de la subred
$subnetId = az network vnet subnet show `
  --resource-group $vnetResourceGroup `
  --vnet-name $vnetName `
  --name $subnetName `
  --query id -o tsv

# Integrar Web App con VNet DMZ
az webapp vnet-integration add `
  --name $webAppName `
  --resource-group $resourceGroup `
  --vnet $vnetName `
  --subnet $subnetName

# Verificar integración
az webapp vnet-integration list `
  --name $webAppName `
  --resource-group $resourceGroup
```

### 4. Configurar Variables de Entorno (Opcional)

```bash
# Configurar connection string como variable de entorno
az webapp config appsettings set `
  --name $webAppName `
  --resource-group $resourceGroup `
  --settings `
    DB_HOST="mysql-forrubrica1.mysql.database.azure.com" `
    DB_PORT="3306" `
    DB_USER="AzureAdmin" `
    DB_PASS="Dragonfury3728" `
    DB_NAME="testdb"
```

### 5. Crear y Aplicar NSG en Subred DMZ

```bash
# Crear NSG
$nsgName = "NSG-DMZ"

az network nsg create `
  --name $nsgName `
  --resource-group $vnetResourceGroup `
  --location $location

# Permitir tráfico saliente a MySQL (PRD)
az network nsg rule create `
  --name "Allow-MySQL-to-PRD" `
  --nsg-name $nsgName `
  --resource-group $vnetResourceGroup `
  --priority 100 `
  --direction Outbound `
  --access Allow `
  --protocol Tcp `
  --destination-port-ranges 3306 `
  --destination-address-prefixes "10.2.0.0/24" `
  --description "Permitir MySQL hacia subred PRD"

# Permitir tráfico saliente a PostgreSQL (PRD)
az network nsg rule create `
  --name "Allow-PostgreSQL-to-PRD" `
  --nsg-name $nsgName `
  --resource-group $vnetResourceGroup `
  --priority 110 `
  --direction Outbound `
  --access Allow `
  --protocol Tcp `
  --destination-port-ranges 5432 `
  --destination-address-prefixes "10.2.0.0/24" `
  --description "Permitir PostgreSQL hacia subred PRD"

# Denegar tráfico a CTG
az network nsg rule create `
  --name "Deny-to-CTG" `
  --nsg-name $nsgName `
  --resource-group $vnetResourceGroup `
  --priority 200 `
  --direction Outbound `
  --access Deny `
  --protocol "*" `
  --destination-address-prefixes "10.3.0.0/24" `
  --description "Denegar tráfico hacia subred CTG"

# Denegar tráfico a LAN
az network nsg rule create `
  --name "Deny-to-LAN" `
  --nsg-name $nsgName `
  --resource-group $vnetResourceGroup `
  --priority 210 `
  --direction Outbound `
  --access Deny `
  --protocol "*" `
  --destination-address-prefixes "10.4.0.0/24" `
  --description "Denegar tráfico hacia subred LAN"

# Asociar NSG a la subred DMZ
az network vnet subnet update `
  --name $subnetName `
  --vnet-name $vnetName `
  --resource-group $vnetResourceGroup `
  --network-security-group $nsgName
```

### 6. Configurar Base de Datos MySQL

```bash
# Crear base de datos si no existe
az mysql flexible-server db create `
  --resource-group $resourceGroup `
  --server-name mysql-forrubrica1 `
  --database-name testdb

# Permitir acceso desde VNet DMZ
az mysql flexible-server vnet-rule create `
  --resource-group $resourceGroup `
  --server-name mysql-forrubrica1 `
  --name "Allow-DMZ-Subnet" `
  --vnet-name $vnetName `
  --subnet $subnetName
```

## 🧪 Validación y Pruebas

### 1. Acceder a la Web App

```bash
# Obtener URL de la Web App
az webapp show `
  --name $webAppName `
  --resource-group $resourceGroup `
  --query defaultHostName -o tsv
```

Abre la URL en tu navegador: `https://webapp-rubrica2-dmz.azurewebsites.net`

### 2. Ejecutar Pruebas desde la Interfaz Web

1. **Probar Conexión**: Click en "Probar Conexión a MySQL"
2. **Crear Tabla**: Click en "Crear Tabla" para crear la tabla de prueba
3. **Insertar Datos**: Completa el formulario y click en "Insertar Registro"
4. **Consultar Datos**: Click en "Ver Últimos 10 Registros"

### 3. Ejecutar Script de Prueba CLI (Opcional)

Si tienes acceso SSH a la Web App:

```bash
# Conectar por SSH
az webapp ssh --name $webAppName --resource-group $resourceGroup

# Ejecutar script de prueba
cd /home/site/wwwroot
php db_test.php
```

### 4. Verificar Logs

```bash
# Ver logs en tiempo real
az webapp log tail `
  --name $webAppName `
  --resource-group $resourceGroup

# Descargar logs
az webapp log download `
  --name $webAppName `
  --resource-group $resourceGroup `
  --log-file logs.zip
```

## 📁 Estructura de Archivos

```
Rubrica-2/
├── index.php           # Aplicación web principal con interfaz gráfica
├── config.php          # Archivo de configuración centralizado
├── db_test.php         # Script CLI para pruebas de conexión
└── README.md           # Este archivo
```

## 🔒 Configuración de Seguridad

### Credenciales de Base de Datos
- **Host**: `mysql-forrubrica1.mysql.database.azure.com`
- **Port**: `3306`
- **Usuario**: `AzureAdmin`
- **Contraseña**: `Dragonfury3728`
- **SSL**: Required

### Reglas NSG Aplicadas

| Nombre | Prioridad | Dirección | Acción | Protocolo | Puertos | Destino |
|--------|-----------|-----------|---------|-----------|---------|---------|
| Allow-MySQL-to-PRD | 100 | Outbound | Allow | TCP | 3306 | 10.2.0.0/24 |
| Allow-PostgreSQL-to-PRD | 110 | Outbound | Allow | TCP | 5432 | 10.2.0.0/24 |
| Deny-to-CTG | 200 | Outbound | Deny | Any | Any | 10.3.0.0/24 |
| Deny-to-LAN | 210 | Outbound | Deny | Any | Any | 10.4.0.0/24 |

## ⚠️ Solución de Problemas

### Error de Conexión a MySQL

1. **Verificar integración VNet**:
   ```bash
   az webapp vnet-integration list --name $webAppName --resource-group $resourceGroup
   ```

2. **Verificar NSG**:
   ```bash
   az network nsg rule list --nsg-name NSG-DMZ --resource-group $vnetResourceGroup --output table
   ```

3. **Verificar firewall de MySQL**:
   ```bash
   az mysql flexible-server firewall-rule list --resource-group $resourceGroup --server-name mysql-forrubrica1
   ```

### Error "PDO extension not loaded"

```bash
# Verificar extensiones PHP habilitadas
az webapp config show --name $webAppName --resource-group $resourceGroup --query phpVersion
```

### Logs no aparecen

```bash
# Habilitar logging
az webapp log config `
  --name $webAppName `
  --resource-group $resourceGroup `
  --application-logging filesystem `
  --level verbose
```

## 📊 Monitoreo

### Application Insights (Recomendado)

```bash
# Habilitar Application Insights
az monitor app-insights component create `
  --app $webAppName `
  --location $location `
  --resource-group $resourceGroup

# Conectar con Web App
$instrumentationKey = az monitor app-insights component show `
  --app $webAppName `
  --resource-group $resourceGroup `
  --query instrumentationKey -o tsv

az webapp config appsettings set `
  --name $webAppName `
  --resource-group $resourceGroup `
  --settings APPINSIGHTS_INSTRUMENTATIONKEY=$instrumentationKey
```

## 📝 Notas Importantes

1. **Cambiar la contraseña**: La contraseña está en texto plano en este ejemplo. En producción, usa Azure Key Vault.

2. **Nombre de la base de datos**: Asegúrate de cambiar `testdb` al nombre real de tu base de datos.

3. **Rangos de IP**: Los rangos `10.2.0.0/24`, `10.3.0.0/24`, `10.4.0.0/24` son ejemplos. Ajústalos según tu configuración real.

4. **SSL/TLS**: La conexión a MySQL requiere SSL. Las opciones PDO están configuradas para esto.

## 🎯 Checklist de Implementación

- [ ] App Service Plan (Linux) creado
- [ ] Web App creada con PHP 8.2
- [ ] Código subido a la Web App
- [ ] Integración VNet configurada (DMZ)
- [ ] NSG creado y aplicado a subred DMZ
- [ ] Reglas NSG configuradas (Allow MySQL/PostgreSQL, Deny CTG/LAN)
- [ ] Base de datos MySQL accesible desde VNet
- [ ] Prueba de conexión exitosa desde navegador
- [ ] Datos insertados y consultados correctamente

## 📚 Referencias

- [Azure App Service Documentation](https://docs.microsoft.com/azure/app-service/)
- [Azure Virtual Network Integration](https://docs.microsoft.com/azure/app-service/web-sites-integrate-with-vnet)
- [Azure Database for MySQL](https://docs.microsoft.com/azure/mysql/)
- [Network Security Groups](https://docs.microsoft.com/azure/virtual-network/network-security-groups-overview)

---

**Autor**: SergioA3728  
**Proyecto**: Rúbrica 2 - Minería de Datos  
**Fecha**: Octubre 2025
