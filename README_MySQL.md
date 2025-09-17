# Sistema de Pedidos de Buñuelos - Configuración MySQL para WAMP

## Descripción

Este sistema ahora soporta tanto almacenamiento en archivos JSON como base de datos MySQL. Por defecto usa JSON, pero puede configurarse para usar MySQL con phpMyAdmin en WAMP server.

## Configuración para WAMP Server

### 1. Preparar MySQL en WAMP

1. Abre WAMP Server y asegúrate de que MySQL esté ejecutándose
2. Abre phpMyAdmin (generalmente en `http://localhost/phpmyadmin`)
3. Crea una nueva base de datos llamada `bunuelos_db`

### 2. Importar el esquema

1. En phpMyAdmin, selecciona la base de datos `bunuelos_db`
2. Ve a la pestaña "Importar"
3. Selecciona el archivo `database/schema.sql` desde este proyecto
4. Ejecuta la importación

Esto creará las tablas necesarias e insertará los elementos del menú.

### 3. Configurar variables de entorno

Para usar MySQL, configura las siguientes variables:

**Opción A: Variables de entorno del sistema**
```bash
STORAGE_METHOD=mysql
DB_HOST=localhost
DB_PORT=3306
DB_NAME=bunuelos_db
DB_USER=root
DB_PASSWORD=
```

**Opción B: Crear archivo .env (no incluido en git)**
```env
STORAGE_METHOD=mysql
DB_HOST=localhost
DB_PORT=3306
DB_NAME=bunuelos_db
DB_USER=root
DB_PASSWORD=
```

### 4. Migrar datos existentes (opcional)

Si ya tienes pedidos en JSON y quieres migrarlos a MySQL:

```bash
php database/migrate_from_json.php
```

Este script:
- Verificará la conexión a MySQL
- Migrará todos los pedidos de JSON a MySQL
- Creará un respaldo del archivo JSON

## Uso

### Cambiar entre métodos de almacenamiento

**Para usar JSON (por defecto):**
- No configures `STORAGE_METHOD` o ponlo como `json`

**Para usar MySQL:**
- Configura `STORAGE_METHOD=mysql` y las credenciales de base de datos

### Verificar el método actual

La API incluye el método de almacenamiento actual en sus respuestas:

```json
{
  "success": true,
  "data": [...],
  "storage_method": "json"  // o "mysql"
}
```

## Estructura de Base de Datos

### Tablas principales:

- **`menu_items`**: Elementos del menú (buñuelos)
- **`orders`**: Pedidos principales
- **`order_items`**: Elementos específicos de cada pedido

### Características:

- Precios almacenados en enteros (centavos de peso colombiano)
- Soporte para pedidos físicos y a domicilio
- Validación de precios del lado del servidor
- Cálculo automático de tipo de cola (tradicionales/especiales/mixtos)

## Ventajas de MySQL

- **Consistencia**: Transacciones ACID para pedidos
- **Concurrencia**: Múltiples usuarios simultáneos
- **Consultas**: Filtros y reportes avanzados
- **Escalabilidad**: Mejor rendimiento con muchos pedidos
- **Administración**: phpMyAdmin para gestión visual

## Respaldo automático

El sistema incluye respaldo automático:
- Al migrar de JSON, se crea un archivo de respaldo
- Los datos JSON se mantienen disponibles como fallback
- Fallo graceful: si MySQL falla, usa JSON automáticamente

## Solución de problemas

### Error de conexión MySQL
1. Verifica que WAMP/MySQL esté ejecutándose
2. Confirma las credenciales en las variables de entorno
3. Asegúrate de que la base de datos `bunuelos_db` existe

### Migraciones fallidas
1. Verifica permisos de escritura en directorio `api/data/`
2. Confirma que el archivo `orders.json` existe y es válido
3. Revisa los logs de PHP para errores específicos

## Archivos importantes

- `config/db.php`: Configuración de base de datos
- `database/schema.sql`: Esquema MySQL
- `database/migrate_from_json.php`: Script de migración
- `api/orders.php`: API con soporte dual (JSON/MySQL)
- `api/menu.php`: API de menú con soporte dual