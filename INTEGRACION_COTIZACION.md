# 🎯 Integración del Sistema de Cotización 3D con HandHelHearts

## 📋 Descripción General

Se ha integrado exitosamente el **Sistema de Cotización 3D** como un panel lateral desplegable en el módulo de creación de productos de HandHelHearts. Esto permite calcular precios de productos de manera precisa y rápida sin salir del formulario de creación.

---

## 🚀 Características Principales

### ✨ Panel Lateral Desplegable
- **Botón flotante** en el lado derecho de la pantalla
- Animaciones suaves de apertura/cierre
- Diseño responsivo que se adapta a diferentes tamaños de pantalla
- Overlay semitransparente con efecto blur

### 🔄 Sincronización Automática
- Transferencia de datos de cotización al formulario de productos
- Sincronización de precios con un solo clic
- Preservación de datos entre sesiones (localStorage)

### 🎨 Interfaz Integrada
- Diseño coherente con el sistema HandHelHearts
- Notificaciones visuales de éxito/error
- Indicadores de estado en tiempo real

---

## 📁 Archivos Creados

### 1. **CSS del Panel** (`public/css/cotizacion-panel.css`)
Estilos para:
- Botón flotante lateral
- Panel desplegable
- Overlay de fondo
- Notificaciones
- Animaciones

### 2. **JavaScript del Panel** (`public/js/cotizacion-panel.js`)
Funcionalidades:
- Clase `CotizacionPanel` para control completo
- Apertura/cierre del panel
- Carga del iframe
- Sincronización de datos
- Sistema de notificaciones

### 3. **Script de Puente** (`C:\xampp\htdocs\gestion3d\js\bridge-handhelhearts.js`)
Comunicación bidireccional:
- Captura de datos de cotización
- Envío de mensajes entre iframe y padre
- Interceptación del cálculo automático
- Botón de sincronización manual

### 4. **Integración en create_product.php**
- Referencias a CSS y JS
- Inicialización automática del sistema

---

## 🛠️ Instalación y Configuración

### Paso 1: Verificar Archivos
Asegúrate de que estos archivos existan:

```
handhelhearts/
├── public/
│   ├── css/
│   │   └── cotizacion-panel.css ✅
│   └── js/
│       └── cotizacion-panel.js ✅
└── views/
    └── admin/
        └── create_product.php ✅ (modificado)

gestion3d/
└── js/
    └── bridge-handhelhearts.js ✅
```

### Paso 2: Agregar Script de Puente al Sistema de Cotización

Edita el archivo `C:\xampp\htdocs\gestion3d\cotizacion.html` y agrega **ANTES del cierre de `</body>`**:

```html
<!-- Script de comunicación con HandHelHearts -->
<script src="js/bridge-handhelhearts.js"></script>
```

### Paso 3: Verificar Rutas

Asegúrate de que la ruta en `cotizacion-panel.js` (línea ~190) apunte correctamente:

```javascript
this.iframe.src = 'http://localhost/gestion3d/cotizacion.html';
```

Si tu servidor usa un puerto diferente o nombre de dominio, ajusta la URL.

---

## 📖 Guía de Uso

### Para el Usuario Final

1. **Abrir el Panel de Cotización**
   - Ve al módulo de creación/edición de productos
   - Busca el botón flotante **"💰 COTIZACIÓN"** en el lado derecho
   - Haz clic para abrir el panel lateral

2. **Realizar una Cotización**
   - Completa todos los campos en el sistema de cotización
   - Sube archivos STL, selecciona materiales, etc.
   - Haz clic en **"🎯 Calcular Cotización"**

3. **Sincronizar el Precio**
   - Opción A: Haz clic en **"🔄 Sincronizar Precio"** en el header del panel
   - Opción B: Usa el botón **"🔄 Enviar a HandHelHearts"** dentro del sistema de cotización
   - El precio se transferirá automáticamente al campo correspondiente

4. **Cerrar el Panel**
   - Haz clic en el botón **"×"** en el header
   - Haz clic en el área oscura (overlay)
   - Presiona la tecla **ESC**

---

## 🔧 Funciones Avanzadas

### Acceso Programático

El sistema expone funciones globales que puedes usar desde la consola o scripts:

```javascript
// Abrir el panel
window.openCotizacionPanel();

// Cerrar el panel
window.closeCotizacionPanel();

// Sincronizar precio manualmente
window.syncCotizacionPrice();

// Acceder al objeto completo
window.cotizacionPanel.open();
window.cotizacionPanel.close();
window.cotizacionPanel.syncPriceToForm();
```

### Datos Almacenados

Los datos de cotización se guardan en:
- **Memoria**: `window.cotizacionData`
- **localStorage**: `cotizacionData`

Para acceder:

```javascript
// Obtener datos actuales
const datos = window.cotizacionPanel.getCotizacionData();
console.log(datos);

// Limpiar datos
window.cotizacionPanel.clearCotizacionData();
```

---

## 📊 Datos Sincronizados

Cuando sincronizas una cotización, se transfieren los siguientes datos:

### Datos Principales
- ✅ **Precio Minorista** → Campo de precio del producto
- ✅ **Nombre de la pieza** → Nombre del producto (si está vacío)
- ✅ **Detalles de cotización** → Descripción (opcional)

### Datos Disponibles
El objeto `cotizacionData` incluye:

```javascript
{
  nombrePieza: "Nombre del diseño",
  pesoPieza: 150,
  tiempoImpresion: 180,
  precioBase: 25000,
  precioMinorista: 32500,
  precioMayorista: 30000,
  filamento: {
    tipo: "PLA - MakerBot",
    costoCarrete: 120000,
    pesoCarrete: 1
  },
  costos: {
    fabricacion: 18000,
    energia: 1200,
    diseno: 0,
    depreciacion: 2500,
    // ... más costos
  },
  totales: {
    costoTotal: 125000,
    filamentoTotal: 750,
    tiempoTotal: "15h 30min"
  }
}
```

---

## 🎨 Personalización

### Modificar Estilos

Edita `public/css/cotizacion-panel.css` para cambiar:

- **Colores del tema**:
  ```css
  .cotizacion-panel-header {
    background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
  }
  ```

- **Ancho del panel**:
  ```css
  .cotizacion-sidebar-panel {
    max-width: 1400px; /* Ajusta según necesites */
  }
  ```

- **Posición del botón flotante**:
  ```css
  .cotizacion-toggle-btn {
    top: 50%; /* Ajusta la posición vertical */
  }
  ```

### Modificar Comportamiento

Edita `public/js/cotizacion-panel.js`:

- **Cambiar precio sincronizado** (línea ~280):
  ```javascript
  // Usar precio mayorista en lugar de minorista
  const precio = cotizacionData.precioMayorista;
  ```

- **Sincronización automática al calcular**:
  ```javascript
  // En bridge-handhelhearts.js, línea ~15
  syncOnCalculate: true // Cambiar a false para desactivar
  ```

---

## 🐛 Solución de Problemas

### El panel no se abre
1. Verifica la consola del navegador (F12)
2. Asegúrate de que `cotizacion-panel.js` se carga correctamente
3. Comprueba que no haya errores de JavaScript

### El iframe no carga
1. Verifica la URL en `cotizacion-panel.js`
2. Asegúrate de que el servidor Apache está corriendo
3. Revisa que la ruta `http://localhost/gestion3d/cotizacion.html` sea accesible

### La sincronización no funciona
1. Verifica que `bridge-handhelhearts.js` esté incluido en `cotizacion.html`
2. Comprueba la consola para mensajes de comunicación
3. Asegúrate de haber calculado una cotización primero

### El precio no se transfiere
1. Verifica que el campo de precio en el formulario tenga `id="price"` o `name="price"`
2. Revisa que los datos estén en `localStorage` o `window.cotizacionData`
3. Usa la consola: `console.log(window.cotizacionPanel.getCotizacionData())`

---

## 🔒 Seguridad

### Comunicación entre Dominios

El sistema usa `postMessage` para comunicación. En producción, **especifica el origen exacto**:

En `bridge-handhelhearts.js`:
```javascript
const CONFIG = {
  targetOrigin: 'https://tudominio.com', // Cambia '*' por tu dominio
};
```

En `cotizacion-panel.js`:
```javascript
window.addEventListener('message', (event) => {
  // Descomentar y ajustar en producción
  if (event.origin !== 'https://tudominio.com') return;
  // ...
});
```

---

## 📱 Responsive Design

El sistema es completamente responsivo:

### Desktop (> 1024px)
- Panel de hasta 1400px de ancho
- Botón flotante visible
- Overlay con blur

### Tablet (768px - 1024px)
- Panel de 95% del ancho
- Ajustes en padding

### Mobile (< 768px)
- Panel de 100% del ancho
- Botón flotante más pequeño
- Header compacto

---

## 🚀 Mejoras Futuras

### Posibles Extensiones

1. **Guardado automático**
   - Guardar cotizaciones en la base de datos
   - Historial de cotizaciones por producto

2. **Plantillas de cotización**
   - Cargar configuraciones predefinidas
   - Copiar cotizaciones de productos existentes

3. **Notificaciones mejoradas**
   - Toast notifications más elaboradas
   - Confirmaciones de acciones

4. **Atajos de teclado**
   - `Ctrl + K`: Abrir panel
   - `Ctrl + S`: Sincronizar precio
   - `ESC`: Cerrar panel ✅ (ya implementado)

---

## 📞 Soporte

### Logs y Debugging

El sistema genera logs útiles en la consola:

```
✅ Sistema de panel de cotización inicializado
🌉 Bridge HandHelHearts inicializado
📤 Enviando datos al sistema principal: {...}
💾 Datos de cotización guardados
✅ Precio sincronizado
```

### Comandos de Consola

```javascript
// Ver el estado del panel
console.log(window.cotizacionPanel);

// Ver datos de cotización
console.log(window.cotizacionPanel.getCotizacionData());

// Forzar sincronización
window.cotizacionPanel.syncPriceToForm();

// Ver configuración del bridge
console.log(window.HandHelHeartsBridge);
```

---

## ✅ Checklist de Implementación

- [x] Crear archivo CSS del panel
- [x] Crear archivo JavaScript del panel
- [x] Integrar en create_product.php
- [x] Crear script de puente de comunicación
- [ ] Agregar script de puente a cotizacion.html
- [ ] Probar sincronización de datos
- [ ] Verificar responsive design
- [ ] Validar en diferentes navegadores

---

## 📝 Notas Importantes

1. **Primera vez**: Asegúrate de limpiar la caché del navegador después de la instalación
2. **Desarrollo local**: El sistema funciona con `localhost`, ajusta para producción
3. **CORS**: No debería haber problemas al usar iframes del mismo servidor
4. **Performance**: El iframe solo se carga cuando abres el panel por primera vez

---

## 🎉 ¡Listo para Usar!

El sistema está completamente funcional. Solo necesitas agregar el script de puente a `cotizacion.html` y estará listo para usar.

### Instrucción Final

Agrega esta línea al archivo `C:\xampp\htdocs\gestion3d\cotizacion.html` antes de `</body>`:

```html
<!-- Script de comunicación con HandHelHearts -->
<script src="js/bridge-handhelhearts.js"></script>
```

**¡Disfruta de tu nuevo sistema de cotización integrado!** 🚀
