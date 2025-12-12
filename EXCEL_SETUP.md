# Configuración del Archivo sorteo.xlsx

## Instrucciones para preparar el archivo Excel

### HOJA 1: "regalos"

Esta hoja contiene los premios que se sortearán.

**Estructura:**

| Columna | Encabezado | Descripción | Ejemplo |
|---------|------------|-------------|---------|
| A | Título del Premio | Nombre descriptivo del premio | "Tablet Samsung Galaxy Tab S9" |
| B | Nombre Imagen | Nombre del archivo de imagen en la carpeta img/ | "1.jpg" |

**Ejemplo completo:**

```
   A                              B
1  Título del Premio              Nombre Imagen
2  Tablet Samsung Galaxy          1.jpg
3  Auriculares Sony WH-1000XM5    2.jpg
4  Smartwatch Garmin Fenix 7      3.jpg
5  Cafetera Nespresso Vertuo      4.jpg
6  Set de maletas Samsonite       5.jpg
7  Altavoz Bluetooth JBL          6.jpg
8  Mochila portátil Premium       7.png
9  Ratón inalámbrico Logitech MX  8.png
```

**Notas importantes:**
- No dejar filas vacías entre premios
- Los nombres de imagen deben coincidir exactamente con los archivos en la carpeta img/
- Soporta formatos: .jpg, .jpeg, .png, .gif
- La fila 1 debe contener los encabezados

---

### HOJA 2: "sorteo"

Esta hoja contiene los participantes del sorteo.

**Estructura:**

| Columna | Encabezado | Descripción | Estado Inicial | Se llena automáticamente |
|---------|------------|-------------|----------------|-------------------------|
| A | Nombre Empleado | Nombre completo del participante | ✅ Debe llenarse | ❌ No |
| B | Unidad Organizativa | Departamento o área | ✅ Debe llenarse | ❌ No |
| C-E | (Opcionales) | Otros datos si se necesitan | - | - |
| F | Premio | Premio ganado | ⚠️ Debe estar VACÍA | ✅ SÍ |

**Ejemplo completo:**

```
   A                    B                   C  D  E  F
1  Nombre Empleado      Unidad Organizativa            Premio
2  Juan Pérez García    Sistemas IT                    
3  María López Ruiz     Marketing Digital              
4  Pedro González       Ventas Nacionales              
5  Ana Martínez         Recursos Humanos               
6  Carlos Sánchez       Desarrollo Web                 
7  Laura Fernández      Diseño Gráfico                 
8  Miguel Torres        Atención al Cliente            
9  Isabel Moreno        Administración                 
10 Roberto Jiménez      Logística                      
...
1030 [Último empleado]  [Su departamento]              
```

**Notas importantes:**
- La columna F (Premio) DEBE estar vacía inicialmente
- El sistema la llenará automáticamente cuando alguien gane
- Pueden haber hasta 1030 participantes (o los que se necesiten)
- No dejar filas vacías entre participantes
- La fila 1 debe contener los encabezados
- Los participantes que ya tengan un premio en la columna F serán excluidos automáticamente

---

## Proceso de llenado automático

### Cuando alguien gana:

1. El sistema selecciona aleatoriamente un participante que NO tenga nada en la columna F
2. Muestra la animación del dado con su número de fila
3. Muestra el nombre (columna A) y departamento (columna B)
4. Escribe el título del premio en la columna F de esa fila
5. Crea un backup automático del archivo completo
6. Continúa con el siguiente premio

### Ejemplo después del sorteo:

```
   A                    B                   F
1  Nombre Empleado      Unidad Organizativa Premio
2  Juan Pérez García    Sistemas IT         Tablet Samsung Galaxy
3  María López Ruiz     Marketing Digital   
4  Pedro González       Ventas Nacionales   Auriculares Sony WH-1000XM5
5  Ana Martínez         Recursos Humanos    
6  Carlos Sánchez       Desarrollo Web      Smartwatch Garmin Fenix 7
```

---

## Checklist antes de iniciar el sorteo

- [ ] El archivo se llama exactamente `sorteo.xlsx`
- [ ] Está guardado en `censo-privado/sorteo.xlsx`
- [ ] Tiene una hoja llamada exactamente "regalos"
- [ ] Tiene una hoja llamada exactamente "sorteo"
- [ ] La hoja "regalos" tiene datos en columnas A y B
- [ ] La hoja "sorteo" tiene datos en columnas A y B
- [ ] La columna F de la hoja "sorteo" está VACÍA
- [ ] Todas las imágenes referenciadas existen en la carpeta `img/`
- [ ] Los nombres de las imágenes coinciden exactamente (mayúsculas/minúsculas)
- [ ] La carpeta `censo-privado` tiene permisos de escritura
- [ ] Se ha hecho una copia de seguridad manual del archivo

---

## Plantilla rápida

Para facilitar la creación, aquí está la estructura básica:

### Hoja "regalos":
```
A                    | B
Título del Premio   | Nombre Imagen
[Premio 1]          | 1.jpg
[Premio 2]          | 2.jpg
...
```

### Hoja "sorteo":
```
A                  | B                     | F
Nombre Empleado    | Unidad Organizativa  | Premio
[Empleado 1]       | [Departamento 1]     |
[Empleado 2]       | [Departamento 2]     |
...
```

---

## Restaurar desde un backup

Si necesitas restaurar el sorteo a un estado anterior:

1. Ve a la carpeta `censo-privado/backups/`
2. Busca el backup con la fecha/hora deseada
3. Copia ese archivo
4. Renómbralo a `sorteo.xlsx`
5. Reemplaza el archivo en `censo-privado/sorteo.xlsx`

Formato de nombres de backup: `sorteo_YYYY-MM-DD_HHmmss.xlsx`

Ejemplo: `sorteo_2025-12-24_143025.xlsx` = 24 de diciembre de 2025, 14:30:25
