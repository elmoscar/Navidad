# 🎄 INICIO RÁPIDO - Sorteo Navideño 🎁

## Pasos para poner en marcha el sorteo

### 1️⃣ Preparar el archivo Excel

1. Abre `censo-privado/sorteo.xlsx` con Excel
2. Asegúrate de tener dos hojas:
   - **"regalos"**: Con premios en columna A y nombres de imagen en columna B
   - **"sorteo"**: Con nombres en columna A, departamentos en columna B, y columna F vacía
3. Guarda y cierra el archivo

> 📖 Ver `EXCEL_SETUP.md` para instrucciones detalladas

### 2️⃣ Preparar las imágenes

1. Coloca todas las imágenes de los premios en la carpeta `img/`
2. Verifica que los nombres coincidan con la columna B de la hoja "regalos"
3. Formatos soportados: `.jpg`, `.jpeg`, `.png`, `.gif`

### 3️⃣ Verificar la configuración

Ejecuta el script de prueba:

```bash
php test_setup.php
```

Si todo está correcto, verás: ✓ SISTEMA LISTO PARA EL SORTEO

### 4️⃣ Iniciar un servidor web

Opción A - PHP integrado (más simple):
```bash
php -S localhost:8000
```

Opción B - Usar tu servidor web local (XAMPP, WAMP, etc.)

### 5️⃣ Abrir el sorteo

1. Abre tu navegador
2. Ve a: `http://localhost:8000/index.html`
3. Revisa el slider de premios
4. Cuando estés listo, haz clic en "🎲 Comenzar Sorteo 🎲"

---

## 🎮 Durante el sorteo

- El dado girará automáticamente
- Se seleccionará un ganador aleatorio
- La información se guardará automáticamente en Excel
- Se creará un backup después de cada premio
- El sorteo continuará hasta entregar todos los premios

---

## ⚠️ Importante

- ✅ Hacer backup manual del Excel antes de empezar
- ✅ No cerrar el navegador durante el sorteo
- ✅ Verificar que la carpeta `censo-privado` tiene permisos de escritura
- ✅ No editar el Excel mientras el sorteo está activo

---

## 🆘 Solución rápida de problemas

### "No se encontró el archivo de sorteo"
→ Verifica que existe `censo-privado/sorteo.xlsx`

### "Error al leer premios/participantes"
→ Verifica los nombres de las hojas: "regalos" y "sorteo"

### Las imágenes no aparecen
→ Verifica que están en `img/` y los nombres coinciden

### No se guardan los ganadores
→ Verifica permisos de escritura en `censo-privado/`

---

## 📁 Estructura esperada

```
navidad/
├── index.html              ← Página web
├── sorteo.php              ← Backend
├── test_setup.php          ← Script de verificación
├── img/                    ← Imágenes de premios
│   ├── 1.jpg
│   ├── 2.jpg
│   └── ...
└── censo-privado/          ← Datos privados
    ├── sorteo.xlsx         ← Excel con datos
    ├── .htaccess           ← Protección
    └── backups/            ← Se crea automáticamente
```

---

## 📞 Checklist pre-sorteo

- [ ] Excel listo con hojas "regalos" y "sorteo"
- [ ] Columna F vacía en hoja "sorteo"
- [ ] Todas las imágenes en carpeta `img/`
- [ ] Test ejecutado con éxito (`php test_setup.php`)
- [ ] Backup manual creado
- [ ] Servidor web iniciado
- [ ] Navegador abierto en la página
- [ ] ¡TODO LISTO! 🎉

---

## 🎯 URLs útiles

- **Sorteo**: http://localhost:8000/index.html
- **Test setup**: Ejecutar `php test_setup.php` en terminal

---

## 💾 Recuperar desde backup

Si algo sale mal:

1. Ve a `censo-privado/backups/`
2. Encuentra el backup correcto (formato: `sorteo_YYYY-MM-DD_HHmmss.xlsx`)
3. Copia ese archivo
4. Renómbralo a `sorteo.xlsx`
5. Reemplaza en `censo-privado/sorteo.xlsx`

---

**¡Que tengas un gran sorteo! 🎄🎁✨**
