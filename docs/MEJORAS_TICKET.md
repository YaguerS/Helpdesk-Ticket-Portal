# Mejoras para el Sistema de Tickets

Este documento describe las mejoras propuestas para el formulario de tickets, separadas en **Front-end** y **Back-end**.

---

## PARTE 1: MEJORAS FRONT-END

### 1.1 Accesibilidad (Accessibility)

**Problema actual:** Los `<label>` no tienen el atributo `for` vinculado a los `id` de los inputs. Los botones de radio no están agrupados correctamente.

**Solución:**

```html
<!-- ANTES (INCORRECTO) -->
<label for="nombre">Nombre</label>
<input type="text" name="nombre">

<!-- DESPUÉS (CORRECTO) -->
<label for="nombre">Nombre</label>
<input type="text" id="nombre" name="nombre" required>
```

Para los radio buttons, usar `<fieldset>` y `<legend>`:

```html
<fieldset>
    <legend>Nivel de urgencia</legend>
    <label>
        <input type="radio" name="urgencia" value="alta">
        Alta
    </label>
    <label>
        <input type="radio" name="urgencia" value="media">
        Media
    </label>
    <label>
        <input type="radio" name="urgencia" value="baja">
        Baja
    </label>
</fieldset>
```

**Beneficio:** Permite que usuarios con lectores de pantalla naveguen correctamente y hace clic en las etiquetas para seleccionar opciones.

---

### 1.2 Validación en Cliente (HTML5 + JavaScript)

**Problema actual:** No hay validación HTML5 ni validación con JavaScript.

**Solución:**

```html
<!-- Validación HTML5 -->
<input type="text" id="nombre" name="nombre" required minlength="2" maxlength="50" 
       pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" 
       placeholder="Ej: Juan">

<textarea id="problema" name="problema" required minlength="10" 
          placeholder="Describe tu incidencia (mínimo 10 caracteres)"></textarea>
```

**Validación JavaScript (opcional):**

```javascript
document.querySelector('form').addEventListener('submit', function(e) {
    const nombre = document.getElementById('nombre').value.trim();
    if (nombre.length < 2) {
        alert('El nombre debe tener al menos 2 caracteres');
        e.preventDefault();
    }
});
```

---

### 1.3 Diseño Responsivo (Responsive Design)

**Problema actual:** El logo se superpone al formulario en pantallas pequeñas. No hay media queries.

**Solución:**

```css
/* Media query para móviles */
@media (max-width: 768px) {
    #img {
        position: relative;
        width: 200px;
        display: block;
        margin: 0 auto 20px;
    }
    
    body {
        height: auto;
        padding: 20px 10px;
    }
    
    .container {
        padding: 20px;
    }
    
    .titulo {
        transform: none;
        text-align: center;
    }
}
```

---

### 1.4 Mejoras de UX

- **Estados de enfoque (focus):** Agregar estilos cuando el usuario está en un campo
- **Placeholder:** Agregar texto de ejemplo en los campos
- **Transiciones:** Animaciones suaves en hover

```css
/* Estados de enfoque */
input:focus, textarea:focus {
    border-color: #ff6b00; /* Color UGT */
    box-shadow: 0 0 5px rgba(255, 107, 0, 0.5);
    background-color: #333;
}

/* Transiciones */
input, textarea {
    transition: all 0.3s ease;
}
```

---

## PARTE 2: MEJORAS BACK-END

### 2.1 ERROR CRÍTICO: Sobreescritura de archivos

**Problema actual:** El código genera nombres de archivo solo con fecha:
```php
$nombre_archivo = "tickets/ticket_" . date("Y-m-d") . ".txt";
// Esto crea: ticket_2025-01-13.txt
// Si se crea otro ticket el mismo día, SOBRESCRIBE el anterior
```

**Solución:** Usar un identificador único (timestamp + número aleatorio):

```php
// Generar nombre de archivo único usando timestamp + número aleatorio
$timestamp = time();
$aleatorio = rand(1000, 9999);
$nombre_archivo = "tickets/ticket_" . date("Y-m-d") . "_" . $timestamp . "_" . $aleatorio . ".txt";

// Output ejemplo: ticket_2025-01-13_1705147200_4521.txt
```

---

### 2.2 Seguridad: Protección CSRF (Cross-Site Request Forgery)

**Problema actual:** No hay protección CSRF. contra ataques Un atacante podría enviar formularios desde otros sitios.

**Solución:**

En el formulario (ticket-form.html), agregar un token oculto:

```php
<?php
// Iniciar sesión para generar token CSRF
session_start();

// Generar token si no existe
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!-- En el formulario -->
<input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
```

En el PHP de procesamiento (guardar_ticket.php):

```php
session_start();

// Validar token CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("Error de seguridad: Token CSRF inválido.");
}

// Regenerar token después de validación exitosa
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
```

---

### 2.3 Seguridad: Sanitización de Entrada (Prevención XSS)

**Problema actual:** Los datos del usuario se almacenan sin sanitizar, permitiendo ataques XSS.

**Solución:**

```php
// Sanitizar inputs
$nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
$apellido = isset($_POST['apellido']) ? trim($_POST['apellido']) : '';
$problema = isset($_POST['problema']) ? trim($_POST['problema']) : '';

// Eliminar caracteres especiales HTML (previene XSS)
$nombre = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
$apellido = htmlspecialchars($apellido, ENT_QUOTES, 'UTF-8');
$problema = htmlspecialchars($problema, ENT_QUOTES, 'UTF-8');

// Validar que solo contenga letras y espacios
if (!preg_match("/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]+$/", $nombre)) {
    die("El nombre contiene caracteres inválidos.");
}
```

---

### 2.4 Validación Adicional en Back-end

```php
// Validar longitud mínima
if (strlen($nombre) < 2) {
    die("El nombre debe tener al menos 2 caracteres.");
}

if (strlen($problema) < 10) {
    die("La descripción debe tener al menos 10 caracteres.");
}

// Validar urgencia
$urgencias_validas = ['alta', 'media', 'baja'];
if (!in_array($urgencia, $urgencias_validas)) {
    die("Nivel de urgencia inválido.");
}
```

---

### 2.5 Manejo de Errores Mejorado

```php
// Verificar si la carpeta existe
if (!is_dir('tickets')) {
    if (!mkdir('tickets', 0755, true)) {
        die("Error: No se pudo crear la carpeta de tickets.");
    }
}

// Verificar permisos de escritura
if (!is_writable('tickets')) {
    die("Error: La carpeta de tickets no tiene permisos de escritura.");
}
```

---

## RESUMEN DE CAMBIOS REQUERIDOS

| Archivo | Mejoras |
|---------|---------|
| `ticket-form.html` | Accesibilidad, validación HTML5, responsive, UX |
| `ticket-style.css` | Media queries, estados focus, mejor estilo |
| `guardar_ticket.php` | CSRF, sanitización, validación, nombre de archivo único, manejo de errores |

---

## EJEMPLO: Flujo de datos mejorado

```
Usuario completa formulario
        ↓
JavaScript valida en cliente (opcional)
        ↓
PHP genera token CSRF y lo mete en sesión
        ↓
Usuario envía formulario
        ↓
PHP verifica:
  1. Método POST ✓
  2. Token CSRF ✓
  3. Campos obligatorios ✓
  4. Sanitización de inputs ✓
  5. Validación de longitud ✓
        ↓
PHP genera nombre único: ticket_2025-01-13_1705147200_4521.txt
        ↓
PHP guarda archivo
        ↓
Muestra mensaje de éxito con enlace para volver
```

---

## PRÓXIMOS PASOS

Para implementar estas mejoras:

1. Actualizar `guardar_ticket.php` con sanitización, CSRF y nombre de archivo único
2. Actualizar `ticket-form.html` con accesibilidad y validación
3. Actualizar `ticket-style.css` con diseño responsivo

¿Desea que proceda con la implementación?

