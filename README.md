# Sorteo Navideño - Unidad Editorial

## Descripción
Sistema web para realizar sorteos de premios navideños con animación de dado y registro automático de ganadores.

## Características
- ✨ Presentación navideña con efecto de nieve
- 🎁 Slider automático de premios
- 🎲 Animación de dado con números aleatorios
- 📊 Registro automático en Excel
- 💾 Backup automático después de cada premio
- 📜 Historial visual de premios entregados
- 🎯 Control para evitar ganadores duplicados

## Estructura de Archivos

```
navidad/
├── index.html          # Página principal del sorteo
├── sorteo.php          # Backend PHP para gestión de datos
├── README.md           # Este archivo
├── img/                # Imágenes de los premios
│   ├── 1.jpg
│   ├── 2.jpg
│   └── ...
└── censo-privado/      # Carpeta privada (no accesible desde web)
    ├── sorteo.xlsx     # Archivo Excel con datos
    └── backups/        # Backups automáticos
```

## Configuración del Archivo Excel

El archivo `sorteo.xlsx` debe tener dos hojas:

### Hoja "regalos"
Contiene la información de los premios:
- **Columna A**: Título del premio
- **Columna B**: Nombre del archivo de imagen (ej: 1.jpg, 2.png)

Ejemplo:
```
A                           | B
Título del Premio          | Nombre Imagen
---------------------------|--------------
Tablet Samsung Galaxy      | 1.jpg
Auriculares Sony Premium   | 2.jpg
Smartwatch Garmin         | 3.jpg
```

### Hoja "sorteo"
Contiene la información de los participantes:
- **Columna A**: Nombre empleado
- **Columna B**: Unidad organizativa (departamento)
- **Columna F**: Premio ganado (se rellena automáticamente)

Ejemplo:
```
A                    | B              | ... | F
Nombre Empleado     | Unidad Org.    |     | Premio
--------------------|----------------|-----|-------
Juan Pérez          | Sistemas       |     |
María García        | Marketing      |     |
Pedro López         | Ventas         |     |
```

## Instalación

1. **Requisitos previos:**
   - PHP 7.4 o superior
   - Composer
   - PhpSpreadsheet (ya instalado en ../votaciones/vendor)

2. **Configurar permisos:**
   - La carpeta `censo-privado` debe tener permisos de escritura
   - Se creará automáticamente la carpeta `backups`

3. **Preparar imágenes:**
   - Colocar las imágenes de los premios en la carpeta `img/`
   - Los nombres deben coincidir con la columna B de la hoja "regalos"

4. **Preparar archivo Excel:**
   - Crear o editar `censo-privado/sorteo.xlsx`
   - Llenar las hojas "regalos" y "sorteo" según las especificaciones

## Uso

1. **Iniciar el sorteo:**
   - Abrir `index.html` en un navegador
   - Revisar el slider de premios
   - Hacer clic en "Comenzar Sorteo"

2. **Durante el sorteo:**
   - Se muestra el premio (y su vídeo, si tiene) y después gira el dado
   - Se muestra la información del ganador, se guarda en el Excel (con backup) y aparece en el historial
   - El sorteo **no avanza solo**: aparecen dos botones
     - **Siguiente premio ▶** (o flecha derecha / AvPág en un mando de presentación): pasa al siguiente premio
     - **🔄 Resortear**: quita el premio al ganador mostrado y lo vuelve a sortear; esa persona no vuelve a salir en la sesión
   - "Volver a sortear" en el historial devuelve un premio ya entregado al final de la cola

3. **Finalización:**
   - En el último premio el botón pasa a ser "🏁 Ver ganadores", que muestra la lista completa
   - Cada ganador solo puede ganar un premio
   - Los backups se guardan con fecha y hora

La página es responsive: en pantallas grandes se ven tres columnas (cola de premios, premio actual y ganadores); en tabletas y móviles el premio actual queda arriba y los ganadores debajo.

## Seguridad

- La carpeta `censo-privado` debe estar protegida del acceso web mediante `.htaccess` o configuración del servidor
- Los backups se guardan en `censo-privado/backups/` con timestamp
- El sistema valida que cada participante solo gane una vez

## Personalización

### Cambiar colores:
Editar las variables CSS en `index.html`:
```css
background: linear-gradient(135deg, #1e3c72 0%, #2a5298 50%, #7e22ce 100%);
```

### Ajustar velocidad del dado:
Modificar en JavaScript:
```javascript
const maxIterations = 100;  // Número de giros
const interval = 50;         // Velocidad en ms
```

## Solución de Problemas

### Error: "No se encontró el archivo de sorteo"
- Verificar que existe `censo-privado/sorteo.xlsx`
- Comprobar permisos de lectura

### Error: "No se encontró la hoja regalos/sorteo"
- Verificar nombres exactos de las hojas en Excel
- Los nombres son sensibles a mayúsculas

### Las imágenes no se muestran:
- Verificar que las imágenes existen en `img/`
- Comprobar que los nombres coinciden con el Excel
- Verificar permisos de lectura de la carpeta

### No se guardan los ganadores:
- Verificar permisos de escritura en `censo-privado/`
- Comprobar que PHP tiene acceso a la librería PhpSpreadsheet

## Estructura de Backups

Los backups se nombran con el formato:
```
sorteo_YYYY-MM-DD_HHmmss.xlsx
```

Ejemplo: `sorteo_2025-12-24_143025.xlsx`

## Notas Importantes

- Hacer una copia manual del archivo antes de iniciar el sorteo
- Los backups automáticos se crean después de cada premio
- No cerrar el navegador durante el sorteo
- El sistema no permite ganadores duplicados
- Las filas vacías en Excel se ignoran automáticamente

## Licencia

Uso interno de Unidad Editorial.
